<?php

return [
    // API version used in the generated code
    'api_version' => 'V1',

    // Enable or disable Data Transfer Objects (DTO)
    'dto_enabled' => false,
    'ui_mode' => 'bootstrap',// adminlte - bootstrap

    // Enable or disable policies
    'policies_enabled' => false,

    // Enable or disable API resources
    'api_resource_enabled' => true,

    // Expose query log debug info in API responses (never enable in production)
    'expose_debug_in_response' => env('LARA_CRUD_EXPOSE_DEBUG', false),

    /*
     * What BaseController::create() and update() pass to the service.
     * - enforce: drops a top-level key the client sent that no rule validated and the
     *   form request did not set itself; keys the request merged (company_id from the
     *   authenticated user, a hashed password) stay
     * - monitor: everything, and a warning lists the keys enforce would drop
     *   (key names only, never values)
     * - off: everything, as before 0.9.0
     * Anything else counts as enforce.
     */
    'input_filter' => env('LARA_CRUD_INPUT_FILTER', 'enforce'),

    /*
     * The most rows `?getAllRecords` returns from an index. 0 or less means no limit.
     * A response that hits the limit is cut there and logged as a warning.
     */
    'get_all_records_limit' => (int) env('LARA_CRUD_GET_ALL_RECORDS_LIMIT', 1000),

    // The default model primary key type (int, uuid, ulid) --> default is uuid
    'primary_key_fields_type' => 'id',

    // Endpoint to create the main model
    'create-main-model-on-endpoint' => '',

    // Template names for various components
    'template-names' => [
        // Controllers
        'api-controllers' => 'api-controller.ae',
        'web-controllers' => 'web-controller.ae',

        // Services and Repositories
        'services' => 'services.ae',
        'repositories' => 'repositories.ae',

        // DTO templates
        'dto' => 'dto.ae',
        'list-dto' => 'list-dto.ae',
        'show-dto' => 'show-dto.ae',
        'index-dto' => 'index-dto.ae',
        'card-dto' => 'card-dto.ae',
        'dto-mapper' => 'dto-mapper.ae',

        // Filters and Requests
        'filters' => 'filters.ae',
        'request' => 'request.ae',

        // API Resource templates
        'list-resource' => 'list-resource.ae',
        'show-resource' => 'show-resource.ae',
        'index-resource' => 'index-resource.ae',

        // Model templates
        'model' => 'model.ae',
        'selectors' => 'selectors.ae',
        'sup-selectors' => 'sup-selectors.ae',
        'sup-model' => 'sup-model.ae',
        'policies' => 'policies.ae',
        'model-relations' => 'model-relations.ae',
        'model-filters' => 'model-filters.ae',
        'routes' => 'routes.ae',
    ],

    // Base classes for various components
    'base_controller_class' => '',
    'base_selector_class' => '',
    'base_repository_class' => '',
    'base_service_class' => '',
    'base_dto_class' => '',
    'base_model_class' => '',
    'base_policy_class' => '',
    'base_resource_class' => '',
    'base_filter_class' => '',
    'base_request_class' => '',
    'base_mapper_class' => '',
    'base_event_class' => '',
    'base_listener_class' => '',
    'base_notification_class' => '',
    'base_scope_class' => '',
    'base_trait_class' => '',
    'base_route_dir' => base_path('routes' . DIRECTORY_SEPARATOR),
    'base_route_file_name' => 'routes',

    // Directory structure configuration
    'dirs' => [
        // Main container directory name
        'main-container-dir-name' => 'MunjzNow',

        // Supplementary container directory name
        'sup-container-dir-name' => '',

        // Separated endpoints configuration
        'separated_endpoints' => [],

        // Directory names for various components
        'dir_names' => [
            'Controllers',
            'DTOs',
            'Resources',
            'Policies',
            'Selectors',
            'Notifications',
            'Events',
            'Listeners',
            'Mappers',
            'Models',
            'Repositories',
            'Requests',
            'Services',
            'Scopes',
            'Traits',
            'Filters',
        ],
    ],
    'hooks' => [
        'enabled' => env('LARA_CRUD_HOOKS_ENABLED', true),
        'debug' => env('LARA_CRUD_HOOKS_DEBUG', false),

        'queue_connection' => env('LARA_CRUD_QUEUE_CONNECTION', 'default'),
        'batch_queue' => env('LARA_CRUD_BATCH_QUEUE', 'batch'),

        'default_service_hooks' => [
            'global' => true,       // Authentication, authorization, audit logging
            'crud' => true,         // Validation, notifications
            'performance' => false, // Performance monitoring hooks
            'caching' => false      // Cache management hooks
        ],

        'global_hooks' => [ // TODO
            // Global hooks that apply to all services
            /*
           // Example global authentication hook
           [
               'method' => '*',
               'phase' => 'before',
               'hook' => \Ahmed3bead\LaraCrud\BaseClasses\Hooks\AuthenticationHook::class,
               'strategy' => 'sync',
               'options' => ['priority' => 5]
           ],

           // Example global audit log hook
           [
               'method' => '*',
               'phase' => 'after',
               'hook' => \Ahmed3bead\LaraCrud\BaseClasses\Hooks\AuditLogHook::class,
               'strategy' => 'queue',
               'options' => ['priority' => 95]
           ],
           */
        ]
    ]
];
