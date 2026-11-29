<?php

namespace Tests\Unit;

use App\Models\SeedType;
use App\Models\Tree;
use PHPUnit\Framework\TestCase;

class TreeProgressTest extends TestCase
{
    public function test_porcentaje_usa_los_cuidados_requeridos_de_la_semilla(): void
    {
        $tree = new Tree([
            'level' => 2,
            'progress' => 3,
            'status' => Tree::ACTIVE,
        ]);
        $tree->setRelation('seedType', new SeedType(['cares_by_level' => 5]));

        $this->assertSame(5, $tree->required_cares);
        $this->assertSame(60, $tree->progress_percent);
    }

    public function test_porcentaje_en_varios_valores_de_progreso(): void
    {
        $casos = [
            [0, 0],
            [1, 20],
            [3, 60],
            [4, 80],
            [5, 100],
            [99, 100],
        ];

        foreach ($casos as [$progress, $esperado]) {
            $tree = new Tree([
                'level' => 1,
                'progress' => $progress,
                'status' => Tree::ACTIVE,
            ]);
            $tree->setRelation('seedType', new SeedType(['cares_by_level' => 5]));

            $this->assertSame($esperado, $tree->progress_percent, "Progreso {$progress}");
        }
    }

    public function test_estados_terminales_estan_completos(): void
    {
        foreach ([Tree::MATURE, Tree::HARVESTED] as $status) {
            $tree = new Tree([
                'level' => Tree::MAX_LEVEL,
                'progress' => 0,
                'status' => $status,
            ]);
            $tree->setRelation('seedType', new SeedType(['cares_by_level' => 5]));

            $this->assertSame(100, $tree->progress_percent, "Estado {$status}");
        }
    }

    public function test_valores_invalidos_de_cuidados_no_dividen_por_cero(): void
    {
        foreach ([0, null] as $cares) {
            $tree = new Tree([
                'level' => 1,
                'progress' => 7,
                'status' => Tree::ACTIVE,
            ]);
            $tree->setRelation('seedType', new SeedType(['cares_by_level' => $cares]));

            $this->assertSame(1, $tree->required_cares);
            $this->assertSame(100, $tree->progress_percent);
        }
    }

    public function test_un_progreso_negativo_no_da_un_porcentaje_negativo(): void
    {
        $tree = new Tree([
            'level' => 1,
            'progress' => -3,
            'status' => Tree::ACTIVE,
        ]);
        $tree->setRelation('seedType', new SeedType(['cares_by_level' => 5]));

        $this->assertSame(0, $tree->progress_percent);
    }
}
