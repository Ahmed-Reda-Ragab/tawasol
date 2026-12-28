<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Assert;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * Proves a resource is isolated between workspaces (roadmap P0-11).
 *
 *     workspaceIsolation(fn (): Lead => Lead::factory()->create())
 *         ->list(route('leads.index'), fn (Lead $lead): string => $lead->name)
 *         ->view(fn (Lead $lead): string => route('leads.show', $lead))
 *         ->update(fn (Lead $lead): string => route('leads.update', $lead), ['name' => 'Changed'])
 *         ->delete(fn (Lead $lead): string => route('leads.destroy', $lead))
 *         ->assert();
 *
 * The record is created inside workspace A. A's owner must reach it through
 * the list and view routes (so a route that 404s for everyone cannot pass),
 * and the update and delete routes must exist. Then B's owner must not see it
 * in the list, gets 403 or 404 on every route, and the record is unchanged.
 */
final class WorkspaceIsolation
{
    /** @var array{uri: string, marker: Closure(Model): string}|null */
    private ?array $list = null;

    /** @var list<array{ability: string, method: string, uri: Closure(Model): string, data: array<string, mixed>|Closure(Model): array<string, mixed>}> */
    private array $routes = [];

    /**
     * @param  Closure(): Model  $makeRecord  runs inside workspace A
     */
    public function __construct(
        private readonly TestCase $test,
        private readonly Closure $makeRecord,
    ) {}

    /**
     * @param  Closure(Model): string  $marker  text that shows the record in the list
     */
    public function list(string $uri, Closure $marker): self
    {
        $this->list = ['uri' => $uri, 'marker' => $marker];

        return $this;
    }

    /**
     * @param  Closure(Model): string  $uri
     */
    public function view(Closure $uri): self
    {
        return $this->route('view', 'GET', $uri);
    }

    /**
     * @param  Closure(Model): string  $uri
     * @param  array<string, mixed>|Closure(Model): array<string, mixed>  $data  a closure when the payload names the record
     */
    public function update(Closure $uri, array|Closure $data, string $method = 'PUT'): self
    {
        return $this->route('update', $method, $uri, $data);
    }

    /**
     * @param  Closure(Model): string  $uri
     */
    public function delete(Closure $uri): self
    {
        return $this->route('delete', 'DELETE', $uri);
    }

    public function assert(): void
    {
        Assert::assertTrue($this->list !== null || $this->routes !== [], 'Give the isolation check at least one route.');

        $owner = Workspace::factory()->create();
        $outsider = Workspace::factory()->create();
        $record = app(CurrentWorkspace::class)->runAs($owner->toContext(), $this->makeRecord);
        $stored = $this->stored($record);

        $this->ownerReaches($owner, $record);
        $this->outsiderIsKeptOut($outsider, $record);

        Assert::assertSame($stored, $this->stored($record), 'Another workspace changed or deleted the record.');
    }

    private function ownerReaches(Workspace $owner, Model $record): void
    {
        $this->test->actingAs($owner->owner);

        if ($this->list !== null) {
            $this->test->get($this->list['uri'])->assertOk()->assertSeeText(($this->list['marker'])($record));
        }

        foreach ($this->routes as $route) {
            $uri = ($route['uri'])($record);

            if ($route['ability'] === 'view') {
                $this->test->get($uri)->assertOk();

                continue;
            }

            Route::getRoutes()->match(Request::create($uri, $route['method']));
        }
    }

    private function outsiderIsKeptOut(Workspace $outsider, Model $record): void
    {
        $this->test->actingAs($outsider->owner);

        if ($this->list !== null) {
            $this->test->get($this->list['uri'])->assertOk()->assertDontSeeText(($this->list['marker'])($record));
        }

        foreach ($this->routes as $route) {
            $data = $route['data'] instanceof Closure ? ($route['data'])($record) : $route['data'];
            $response = $this->test->call($route['method'], ($route['uri'])($record), $data);

            $this->assertKeptOut($route['ability'], $response);
        }
    }

    /**
     * @param  TestResponse<Response>  $response
     */
    private function assertKeptOut(string $ability, TestResponse $response): void
    {
        Assert::assertContains(
            $response->getStatusCode(),
            [403, 404],
            "Another workspace could {$ability} the record (HTTP {$response->getStatusCode()}).",
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function stored(Model $record): array
    {
        return $record->newQueryWithoutScopes()->findOrFail($record->getKey())->getAttributes();
    }

    /**
     * @param  Closure(Model): string  $uri
     * @param  array<string, mixed>|Closure(Model): array<string, mixed>  $data
     */
    private function route(string $ability, string $method, Closure $uri, array|Closure $data = []): self
    {
        $this->routes[] = ['ability' => $ability, 'method' => $method, 'uri' => $uri, 'data' => $data];

        return $this;
    }
}
