<?php

namespace Bchalier\LaravelOpenapiDoc\App\Models;

use Bchalier\LaravelOpenapiDoc\App\Contracts\Parsable;
use Closure;
use Faker\Generator;
use Illuminate\Contracts\Validation\Rule as RuleContract;
use Illuminate\Contracts\Validation\ValidationRule as ModernValidationRule;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Concerns\FormatsMessages;
use Illuminate\Validation\ValidationRuleParser;

class ValidationExtractor
{
    use Concerns\ParseRules;
    use Concerns\RulesGetters;
    use Concerns\RulesSetters;
    use Concerns\GuessBlanks;
    use FormatsMessages;

    private const GUESSABLE = ['example'];
    private const INTEGRATED_RULES = [ // rules that should not be listed in $rules
        'required',
    ];

    public const TYPE_STRING = 'string';
    public const TYPE_BOOLEAN = 'boolean';
    public const TYPE_INTEGER = 'integer';
    public const TYPE_NUMBER = 'number';
    public const TYPE_OBJECT = 'object';
    public const TYPE_ARRAY = 'array';
    public const TYPE_FILE = 'file'; // NOT YET SUPPORTED

    /**
     * The array of custom error messages.
     */
    public array $customMessages = [];

    /**
     * The size related validation rules.
     */
    protected array $sizeRules = ['Size', 'Between', 'Min', 'Max', 'Gt', 'Lt', 'Gte', 'Lte'];

    protected ?string $name;

    protected array $rules = [];

    /**
     * The application's own Faker generator, shared by every extractor: one of their own would reseed PHP's random
     * numbers when it is freed, so an application that seeds them gets different examples from one run to the next.
     */
    protected Generator $faker;

    protected Translator $translator;

    protected array $messages = [];

    protected array $data = [];

    // For compatibility with Illuminate\Validation\Concerns\FormatsMessages
    protected array $customAttributes = [];

    /**
     * ValidationExtractor constructor.
     *
     * @param string|null $name
     */
    public function __construct(?string $name)
    {
        $this->faker = app(Generator::class);
        $this->setName($name);

        $this->translator = app('translator');
    }

    /**
     * Find all the attributes not already set by the rules based on self::GUESSABLE
     */
    public function guessTheBlanks(): void
    {
        foreach (self::GUESSABLE as $attribute) {
            if (empty($this->$attribute)) {
                $attribute = ucfirst($attribute);
                $method = "guess{$attribute}";

                $this->$method();
            }
        }
    }

    /**
     * @return array
     */
    public function toArray(): array
    {
        return [
            'rules' => $this->rules,
            'type' => $this->type,
            'required' => $this->required,
            'min' => $this->min,
            'max' => $this->max,
            'enum' => $this->enum,
            'example' => $this->example,
            'validCharacters' => $this->validCharacters,
            'requiredCharacters' => $this->requiredCharacters,
            'endsWith' => $this->endsWith,
        ];
    }

    /**
     * @param array $rules
     */
    protected function parseRules(array $rules): void
    {
        foreach ($rules as $rule) {
            $this->parseRule($rule);
        }
    }

    protected function parseRule($ruleRaw): void
    {
        // If an array of rules is provided, parse each one
        if (is_array($ruleRaw)) {
            foreach ($ruleRaw as $r) {
                $this->parseRule($r);
            }
            return;
        }

        // Ignore closures (cannot be parsed for documentation)
        if ($ruleRaw instanceof Closure) {
            return;
        }

        // Handle object-based rules before sending anything to ValidationRuleParser
        if ($ruleRaw instanceof RuleContract || $ruleRaw instanceof ModernValidationRule) {
            // For object rules there are no string parameters to parse here
            $this->parseUsingCustomRule($ruleRaw, []);
            return;
        }

        // At this point we expect a string rule
        [$rule, $parameters] = ValidationRuleParser::parse($ruleRaw);

        if (empty($rule)) {
            return;
        }

        if (is_string($rule) && str_contains($rule, '|')) {
            $this->parseRule(explode('|', $rule));
            return;
        }

        $message = $this->messageFromRule($rule);
        if ($message !== null) {
            $this->messages[] = $this->makeReplacements(
                $message,
                $this->getName(),
                $rule,
                $parameters
            );
        }

        $method = "parse{$rule}";

        if (method_exists($this, $method)) {
            $this->$method($parameters);
        }

        if (!in_array($ruleRaw, self::INTEGRATED_RULES)) {
            $this->rules[] = $ruleRaw;
        }
    }

    /**
     * @param RuleContract $rule
     * @param array        $parameters
     */
    protected function parseUsingCustomRule(object $rule, array $parameters = []): void
    {
        if (!$rule instanceof Parsable) {
            Log::notice('The rule ' . get_class($rule) . ' does not implement ' . Parsable::class . ' and will not be documented.');
            return;
        }

        $rule->parse($this);
        $this->rules[] = $rule;
    }

    /**
     * @param $rule
     * @return string
     */
    protected function messageFromRule($rule): ?string
    {
        $lowerRule = Str::snake($rule);

        $customMessage = $this->getCustomMessageFromTranslator(
            $customKey = "validation.custom.{$this->getName()}.{$lowerRule}"
        );

        // First we check for a custom defined validation message for the attribute
        // and rule. This allows the developer to specify specific messages for
        // only some attributes and rules that need to get specially formed.
        if ($customMessage !== $customKey) {
            return $customMessage;
        }

        // If the rule being validated is a "size" rule, we will need to gather the
        // specific error message for the type of attribute being validated such
        // as a number, file or string which all have different message types.
        elseif (in_array($rule, $this->sizeRules)) {
            return $this->getSizeMessage($this->getName(), $rule);
        }

        // Finally, if no developer specified messages have been set, and no other
        // special messages apply for this rule, we will just pull the default
        // messages out of the translator service for this validation rule.
        $key = "validation.{$lowerRule}";

        if ($key != ($value = __($key))) {
            return $value;
        }

        return null;
    }

    /**
     * Get the data type of the given attribute (here for compatibility with the FormatsMessages trait).
     *
     * @param string $attribute
     * @return string
     */
    protected function getAttributeType($attribute): string
    {
        return $this->getType() ?? self::TYPE_STRING;
    }

    /**
     * Get the primary attribute name (here for compatibility with the FormatsMessages trait).
     *
     * For example, if "name.0" is given, "name.*" will be returned.
     *
     * @param string $attribute
     * @return string
     */
    protected function getPrimaryAttribute($attribute): string
    {
        return $attribute;
    }

    /**
     * Get the value of a given attribute (here for compatibility with the FormatsMessages trait).
     *
     * @param string $attribute
     * @return mixed
     */
    protected function getValue($attribute): void
    {
        return;
    }
}
