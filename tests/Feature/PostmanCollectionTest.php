<?php

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('executes all postman collection requests end to end with valid unified json responses', function (): void {
    $this->seed(DatabaseSeeder::class);

    $collectionPath = base_path('postman/API_Sanitaria.postman_collection.json');
    $environmentPath = base_path('postman/API_Sanitaria.postman_environment.json');

    expect(file_exists($collectionPath))->toBeTrue();
    expect(file_exists($environmentPath))->toBeTrue();

    /** @var array<string, mixed> $collection */
    $collection = json_decode((string) file_get_contents($collectionPath), true, 512, JSON_THROW_ON_ERROR);
    /** @var array<string, mixed> $environment */
    $environment = json_decode((string) file_get_contents($environmentPath), true, 512, JSON_THROW_ON_ERROR);

    /** @var array<string, string> $variables */
    $variables = [];
    foreach ($environment['values'] as $variableEntry) {
        $variables[$variableEntry['key']] = (string) $variableEntry['value'];
    }
    $variables['base_url'] = '';

    $replaceVariables = static function (string $input) use (&$variables): string {
        return (string) preg_replace_callback(
            '/\{\{([a-zA-Z0-9_]+)\}\}/',
            static fn (array $matches): string => $variables[$matches[1]] ?? $matches[0],
            $input
        );
    };

    $executedCount = 0;

    foreach ($collection['item'] as $folder) {
        foreach ($folder['item'] as $item) {
            $name = $item['name'];
            $request = $item['request'];
            $method = $request['method'];

            if (str_starts_with($name, '1.1 ')) {
                $variables['registered_email'] = 'ana.torres.test@salud.es';
            }

            $uri = $replaceVariables($request['url']['raw']);
            $headers = ['Accept' => 'application/json'];

            if (isset($request['auth']['type']) && $request['auth']['type'] === 'bearer') {
                $tokenValue = $replaceVariables($request['auth']['bearer'][0]['value']);
                $headers['Authorization'] = 'Bearer '.$tokenValue;
            }

            $payload = [];
            if (isset($request['body']['raw']) && trim($request['body']['raw']) !== '') {
                $resolvedBody = $replaceVariables($request['body']['raw']);
                /** @var array<string, mixed> $decodedBody */
                $decodedBody = json_decode($resolvedBody, true, 512, JSON_THROW_ON_ERROR);
                $payload = $decodedBody;
            }

            $response = $this->flushHeaders()->withHeaders($headers)->json($method, $uri, $payload);

            $scriptLines = implode("\n", $item['event'][count($item['event']) - 1]['script']['exec']);
            preg_match('/to\.have\.status\((\d+)\)/', $scriptLines, $statusMatches);
            $expectedStatus = (int) $statusMatches[1];

            expect($response->getStatusCode())
                ->toBe($expectedStatus, "Request [{$name}] returned unexpected status.");

            $response->assertJsonStructure(['success', 'message', 'data']);

            if (str_starts_with($name, '1.2 ')) {
                $variables['patient_token'] = (string) $response->json('data.token');
                $variables['patient_id'] = (string) $response->json('data.user.id');
            } elseif (str_starts_with($name, '1.3 ')) {
                $variables['doctor_token'] = (string) $response->json('data.token');
            } elseif (str_starts_with($name, '1.4 ')) {
                $variables['temp_token'] = (string) $response->json('data.token');
            }

            $executedCount++;
        }
    }

    expect($executedCount)->toBe(18);
});
