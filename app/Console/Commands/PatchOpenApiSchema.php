<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class PatchOpenApiSchema extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'scramble:patch-schema';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Patch the OpenAPI schema with custom response examples';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $apiJsonPath = base_path('api.json');

        if (!file_exists($apiJsonPath)) {
            $this->error('api.json not found. Please run scramble:export first.');
            return Command::FAILURE;
        }

        $spec = json_decode(file_get_contents($apiJsonPath), true);

        // Patch resend-invitation endpoint
        if (isset($spec['paths']['/partner/students/{id}/resend-invitation']['post'])) {
            $spec['paths']['/partner/students/{id}/resend-invitation']['post']['responses']['200'] = [
                'description' => '',
                'content' => [
                    'application/json' => [
                        'schema' => [
                            'type' => 'object',
                            'properties' => [
                                'type' => ['type' => 'string', 'enum' => ['SUCCESS']],
                                'code_status' => ['type' => 'integer', 'enum' => [200]],
                                'message' => ['type' => 'string'],
                                'result' => [
                                    'type' => 'object',
                                    'properties' => [
                                        'id' => ['type' => 'string'],
                                        'status' => ['type' => 'string'],
                                        'invitation_expires_at' => ['type' => 'string']
                                    ]
                                ]
                            ],
                            'required' => ['type', 'code_status', 'result']
                        ],
                        'examples' => [
                            'success' => [
                                'value' => [
                                    'type' => 'SUCCESS',
                                    'code_status' => 200,
                                    'message' => 'Invitation resent successfully',
                                    'result' => [
                                        'id' => '8385f82a-b8a4-4561-9100-cc7fca4f9daf',
                                        'status' => 'PENDING',
                                        'invitation_expires_at' => '2026-05-16 09:21:23'
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ];

            file_put_contents($apiJsonPath, json_encode($spec, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            $this->info('OpenAPI schema patched successfully!');
            return Command::SUCCESS;
        }

        $this->warn('Resend-invitation endpoint not found in OpenAPI spec.');
        return Command::SUCCESS;
    }
}
