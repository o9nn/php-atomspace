<?php

declare(strict_types=1);

namespace OpenCog\AtomSpace;

/**
 * Type - Represents atom types in the AtomSpace type hierarchy.
 * 
 * The type system in AtomSpace is hierarchical, with Node and Link as the
 * two fundamental base types. All other types inherit from these.
 * 
 * @package OpenCog\AtomSpace
 */
class Type
{
    /** @var array<string, Type> Registry of all types */
    private static array $registry = [];
    
    /** @var array<string, array<string>> Parent types for each type */
    private static array $parentTypes = [];
    
    /** @var bool Whether the type system has been initialized */
    private static bool $initialized = false;

    private string $name;
    private int $code;
    private ?Type $parent;

    /**
     * Core type codes - these match OpenCog's type hierarchy
     */
    public const ATOM = 0;
    public const NODE = 1;
    public const LINK = 2;
    
    // Node types
    public const CONCEPT_NODE = 10;
    public const PREDICATE_NODE = 11;
    public const NUMBER_NODE = 12;
    public const VARIABLE_NODE = 13;
    public const TYPE_NODE = 14;
    public const SCHEMA_NODE = 15;
    public const GROUNDED_SCHEMA_NODE = 16;
    public const GROUNDED_PREDICATE_NODE = 17;
    public const ANCHOR_NODE = 18;
    public const DEFINED_SCHEMA_NODE = 19;
    public const ITEM_NODE = 20;
    public const TAG_NODE = 21;
    
    // Link types
    public const LIST_LINK = 100;
    public const SET_LINK = 101;
    public const UNORDERED_LINK = 102;
    public const INHERITANCE_LINK = 103;
    public const EVALUATION_LINK = 104;
    public const MEMBER_LINK = 105;
    public const SIMILARITY_LINK = 106;
    public const IMPLICATION_LINK = 107;
    public const EQUIVALENCE_LINK = 108;
    public const AND_LINK = 109;
    public const OR_LINK = 110;
    public const NOT_LINK = 111;
    public const CONTEXT_LINK = 112;
    public const EXECUTION_LINK = 113;
    public const DEFINE_LINK = 114;
    public const LAMBDA_LINK = 115;
    public const EDGE_LINK = 116;
    
    // Arithmetic links
    public const PLUS_LINK = 200;
    public const MINUS_LINK = 201;
    public const TIMES_LINK = 202;
    public const DIVIDE_LINK = 203;
    
    // Query/Pattern links
    public const BIND_LINK = 300;
    public const GET_LINK = 301;
    public const QUERY_LINK = 302;
    public const MEET_LINK = 303;
    public const JOIN_LINK = 304;
    public const DUAL_LINK = 305;
    public const PRESENT_LINK = 306;
    public const ABSENT_LINK = 307;
    public const CHOICE_LINK = 308;
    public const VARIABLE_LIST = 309;
    public const TYPED_VARIABLE_LINK = 310;
    public const QUOTE_LINK = 311;
    public const UNQUOTE_LINK = 312;
    public const GLOB_NODE = 313;

    private function __construct(string $name, int $code, ?Type $parent = null)
    {
        $this->name = $name;
        $this->code = $code;
        $this->parent = $parent;
    }

    /**
     * Initialize the type system with all standard types.
     */
    public static function initialize(): void
    {
        if (self::$initialized) {
            return;
        }

        // Base types
        self::register('Atom', self::ATOM, null);
        self::register('Node', self::NODE, 'Atom');
        self::register('Link', self::LINK, 'Atom');

        // Node types
        self::register('ConceptNode', self::CONCEPT_NODE, 'Node');
        self::register('PredicateNode', self::PREDICATE_NODE, 'Node');
        self::register('NumberNode', self::NUMBER_NODE, 'Node');
        self::register('VariableNode', self::VARIABLE_NODE, 'Node');
        self::register('TypeNode', self::TYPE_NODE, 'Node');
        self::register('SchemaNode', self::SCHEMA_NODE, 'Node');
        self::register('GroundedSchemaNode', self::GROUNDED_SCHEMA_NODE, 'SchemaNode');
        self::register('GroundedPredicateNode', self::GROUNDED_PREDICATE_NODE, 'PredicateNode');
        self::register('AnchorNode', self::ANCHOR_NODE, 'Node');
        self::register('DefinedSchemaNode', self::DEFINED_SCHEMA_NODE, 'Node');
        self::register('ItemNode', self::ITEM_NODE, 'Node');
        self::register('TagNode', self::TAG_NODE, 'Node');
        self::register('GlobNode', self::GLOB_NODE, 'Node');

        // Link types
        self::register('ListLink', self::LIST_LINK, 'Link');
        self::register('SetLink', self::SET_LINK, 'Link');
        self::register('UnorderedLink', self::UNORDERED_LINK, 'Link');
        self::register('InheritanceLink', self::INHERITANCE_LINK, 'Link');
        self::register('EvaluationLink', self::EVALUATION_LINK, 'Link');
        self::register('MemberLink', self::MEMBER_LINK, 'Link');
        self::register('SimilarityLink', self::SIMILARITY_LINK, 'Link');
        self::register('ImplicationLink', self::IMPLICATION_LINK, 'Link');
        self::register('EquivalenceLink', self::EQUIVALENCE_LINK, 'Link');
        self::register('AndLink', self::AND_LINK, 'Link');
        self::register('OrLink', self::OR_LINK, 'Link');
        self::register('NotLink', self::NOT_LINK, 'Link');
        self::register('ContextLink', self::CONTEXT_LINK, 'Link');
        self::register('ExecutionLink', self::EXECUTION_LINK, 'Link');
        self::register('DefineLink', self::DEFINE_LINK, 'Link');
        self::register('LambdaLink', self::LAMBDA_LINK, 'Link');
        self::register('EdgeLink', self::EDGE_LINK, 'Link');

        // Arithmetic links
        self::register('PlusLink', self::PLUS_LINK, 'Link');
        self::register('MinusLink', self::MINUS_LINK, 'Link');
        self::register('TimesLink', self::TIMES_LINK, 'Link');
        self::register('DivideLink', self::DIVIDE_LINK, 'Link');

        // Query/Pattern links
        self::register('BindLink', self::BIND_LINK, 'Link');
        self::register('GetLink', self::GET_LINK, 'Link');
        self::register('QueryLink', self::QUERY_LINK, 'Link');
        self::register('MeetLink', self::MEET_LINK, 'Link');
        self::register('JoinLink', self::JOIN_LINK, 'Link');
        self::register('DualLink', self::DUAL_LINK, 'Link');
        self::register('PresentLink', self::PRESENT_LINK, 'Link');
        self::register('AbsentLink', self::ABSENT_LINK, 'Link');
        self::register('ChoiceLink', self::CHOICE_LINK, 'Link');
        self::register('VariableList', self::VARIABLE_LIST, 'Link');
        self::register('TypedVariableLink', self::TYPED_VARIABLE_LINK, 'Link');
        self::register('QuoteLink', self::QUOTE_LINK, 'Link');
        self::register('UnquoteLink', self::UNQUOTE_LINK, 'Link');

        self::$initialized = true;
    }

    /**
     * Register a new type in the type system.
     */
    public static function register(string $name, int $code, ?string $parentName): Type
    {
        $parent = $parentName !== null ? (self::$registry[$parentName] ?? null) : null;
        $type = new self($name, $code, $parent);
        self::$registry[$name] = $type;
        
        if ($parentName !== null) {
            self::$parentTypes[$name] = [$parentName];
        }
        
        return $type;
    }

    /**
     * Get a type by name.
     */
    public static function get(string $name): ?Type
    {
        self::initialize();
        return self::$registry[$name] ?? null;
    }

    /**
     * Get a type by code.
     */
    public static function getByCode(int $code): ?Type
    {
        self::initialize();
        foreach (self::$registry as $type) {
            if ($type->code === $code) {
                return $type;
            }
        }
        return null;
    }

    /**
     * Check if this type is a subtype of another type.
     */
    public function isA(Type $other): bool
    {
        if ($this->code === $other->code) {
            return true;
        }
        
        $current = $this->parent;
        while ($current !== null) {
            if ($current->code === $other->code) {
                return true;
            }
            $current = $current->parent;
        }
        
        return false;
    }

    /**
     * Check if this type is a Node type.
     */
    public function isNode(): bool
    {
        $nodeType = self::get('Node');
        return $nodeType !== null && $this->isA($nodeType);
    }

    /**
     * Check if this type is a Link type.
     */
    public function isLink(): bool
    {
        $linkType = self::get('Link');
        return $linkType !== null && $this->isA($linkType);
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getCode(): int
    {
        return $this->code;
    }

    public function getParent(): ?Type
    {
        return $this->parent;
    }

    /**
     * Get all registered types.
     * 
     * @return array<string, Type>
     */
    public static function getAllTypes(): array
    {
        self::initialize();
        return self::$registry;
    }

    public function __toString(): string
    {
        return $this->name;
    }
}
