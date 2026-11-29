<?php

namespace Tests\Feature;

use App\Models\SeedType;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TreeProgressPercentTest extends TestCase
{
    use RefreshDatabase;

    public function test_recursos_de_arbol_exponen_cuidados_requeridos_y_porcentaje(): void
    {
        $user = User::factory()->create();
        $seedType = SeedType::factory()->create(['cares_by_level' => 7]);
        $tree = Tree::factory()->for($user)->for($seedType, 'seedType')->create([
            'progress' => 3,
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/trees')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $tree->id)
            ->assertJsonPath('0.progress', 3)
            ->assertJsonPath('0.required_cares', 7)
            ->assertJsonPath('0.progress_percent', 43)
            ->assertJsonStructure([
                '0' => ['id', 'level', 'health', 'progress', 'required_cares', 'progress_percent', 'status', 'next_care_at'],
            ]);

        $this->getJson("/api/trees/{$tree->id}")
            ->assertOk()
            ->assertJsonPath('progress', 3)
            ->assertJsonPath('required_cares', 7)
            ->assertJsonPath('progress_percent', 43);
    }

    public function test_cuidado_devuelve_un_porcentaje_parcial(): void
    {
        $user = User::factory()->create();
        $seedType = SeedType::factory()->create(['cares_by_level' => 4]);
        $tree = Tree::factory()->for($user)->for($seedType, 'seedType')->create([
            'level' => 2,
            'progress' => 1,
        ]);
        Sanctum::actingAs($user);

        $this->postJson("/api/trees/{$tree->id}/care")
            ->assertOk()
            ->assertJsonPath('tree.level', 2)
            ->assertJsonPath('tree.progress', 2)
            ->assertJsonPath('tree.required_cares', 4)
            ->assertJsonPath('tree.progress_percent', 50)
            ->assertJsonStructure([
                'tree' => ['id', 'level', 'health', 'progress', 'required_cares', 'progress_percent', 'status', 'next_care_at'],
            ]);
    }

    public function test_tras_subir_de_nivel_el_porcentaje_vuelve_a_cero(): void
    {
        $user = User::factory()->create();
        $seedType = SeedType::factory()->create(['cares_by_level' => 5]);
        $tree = Tree::factory()->for($user)->for($seedType, 'seedType')->create([
            'level' => 3,
            'progress' => 4,
        ]);
        Sanctum::actingAs($user);

        $this->postJson("/api/trees/{$tree->id}/care")
            ->assertOk()
            ->assertJsonPath('tree.level', 4)
            ->assertJsonPath('tree.progress', 0)
            ->assertJsonPath('tree.required_cares', 5)
            ->assertJsonPath('tree.progress_percent', 0);
    }

    public function test_arbol_mature_devuelve_el_cien_por_ciento(): void
    {
        $user = User::factory()->create();
        $seedType = SeedType::factory()->create(['cares_by_level' => 4]);
        $tree = Tree::factory()->for($user)->for($seedType, 'seedType')->create([
            'level' => 9,
            'progress' => 3,
        ]);
        Sanctum::actingAs($user);

        $this->postJson("/api/trees/{$tree->id}/care")
            ->assertOk()
            ->assertJsonPath('tree.level', 10)
            ->assertJsonPath('tree.status', Tree::MATURE)
            ->assertJsonPath('tree.progress', 0)
            ->assertJsonPath('tree.progress_percent', 100);

        $this->getJson("/api/trees/{$tree->id}")
            ->assertOk()
            ->assertJsonPath('status', Tree::MATURE)
            ->assertJsonPath('progress_percent', 100);
    }

    public function test_cuidados_requeridos_cero_no_provoca_division_por_cero(): void
    {
        $user = User::factory()->create();
        $seedType = SeedType::factory()->create(['cares_by_level' => 0]);
        $tree = Tree::factory()->for($user)->for($seedType, 'seedType')->create([
            'progress' => 2,
        ]);
        Sanctum::actingAs($user);

        $this->getJson("/api/trees/{$tree->id}")
            ->assertOk()
            ->assertJsonPath('required_cares', 1)
            ->assertJsonPath('progress_percent', 100);
    }
}
