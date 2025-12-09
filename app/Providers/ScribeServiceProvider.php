<?php

namespace App\Providers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\ServiceProvider;
use Knuckles\Scribe\Scribe;

class ScribeServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        if (! class_exists(Scribe::class)) {
            return;
        }

        Scribe::afterGenerating(function () {
            $this->modifyPostmanCollection();
        });
    }

    /**
     * Modify Postman collection to add authentication
     */
    private function modifyPostmanCollection(): void
    {
        $postmanPath = public_path('docs/collection.json');

        if (! File::exists($postmanPath)) {
            \Log::warning('Postman collection not found at: '.$postmanPath);

            return;
        }

        $collection = json_decode(File::get($postmanPath), true);

        if (! $collection) {
            \Log::error('Failed to parse Postman collection JSON');

            return;
        }

        // Add token variable (keep baseUrl and other existing variables)
        $this->addTokenVariable($collection);

        // Add collection-level auth
        $collection['auth'] = [
            'type' => 'bearer',
            'bearer' => [
                ['key' => 'token', 'value' => '{{token}}', 'type' => 'string'],
            ],
        ];

        // Process all items
        if (isset($collection['item'])) {
            $this->processPostmanItems($collection['item']);
        }

        File::put($postmanPath, json_encode($collection, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        \Log::info('✓ Postman collection modified successfully');
    }

    /**
     * Add token variable to collection
     */
    private function addTokenVariable(array &$collection): void
    {
        $existingVariables = $collection['variable'] ?? [];
        $hasToken = false;

        foreach ($existingVariables as $var) {
            if (isset($var['key']) && $var['key'] === 'token') {
                $hasToken = true;
                break;
            }
        }

        if (! $hasToken) {
            $existingVariables[] = ['key' => 'token', 'value' => '', 'type' => 'string'];
        }

        $collection['variable'] = $existingVariables;
    }

    /**
     * Process Postman items recursively
     */
    private function processPostmanItems(array &$items): void
    {
        foreach ($items as &$item) {
            if (isset($item['item']) && is_array($item['item'])) {
                $this->processPostmanItems($item['item']);

                continue;
            }

            if (isset($item['request'])) {
                $name = strtolower($item['name'] ?? '');

                // Add token extraction for login/register
                if (str_contains($name, 'login') || str_contains($name, 'register')) {
                    $item['event'] = [[
                        'listen' => 'test',
                        'script' => [
                            'type' => 'text/javascript',
                            'exec' => [
                                '// Auto-save token from login/register',
                                'if (pm.response.code === 200) {',
                                '    try {',
                                '        const response = pm.response.json();',
                                '        if (response.token) {',
                                '            pm.collectionVariables.set("token", response.token);',
                                '            console.log("✓ Token saved successfully:", response.token);',
                                '        }',
                                '    } catch (e) {',
                                '        console.error("Error saving token:", e);',
                                '    }',
                                '}',
                            ],
                        ],
                    ]];
                }

                // Add token removal for logout
                if (str_contains($name, 'logout')) {
                    $item['event'] = [[
                        'listen' => 'test',
                        'script' => [
                            'type' => 'text/javascript',
                            'exec' => [
                                '// Auto-remove token on logout',
                                'if (pm.response.code === 200) {',
                                '    pm.collectionVariables.set("token", "");',
                                '    console.log("✓ Token removed successfully");',
                                '}',
                            ],
                        ],
                    ]];
                }

                // Add auth to all requests
                $item['request']['auth'] = [
                    'type' => 'bearer',
                    'bearer' => [['key' => 'token', 'value' => '{{token}}', 'type' => 'string']],
                ];
            }
        }
    }
}
