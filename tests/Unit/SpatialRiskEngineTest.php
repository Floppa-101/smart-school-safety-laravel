<?php

namespace Tests\Unit;

use App\Services\SecurityHelper;
use App\Services\SpatialRiskEngineService;
use Tests\TestCase;

class SpatialRiskEngineTest extends TestCase
{
    public function test_rust_binary_evaluates_zones_blind_spots_and_evacuation_path(): void
    {
        $service = app(SpatialRiskEngineService::class);
        $binary = $service->getBinaryPath();

        $this->assertNotNull($binary, 'Compiled Rust binary should exist');

        $payload = [
            'nodes' => [
                ['id' => 1, 'label' => '111', 'floor' => 1, 'is_exit' => false, 'is_assembly' => false],
                ['id' => 2, 'label' => 'COR', 'floor' => 1, 'is_exit' => false, 'is_assembly' => false],
                ['id' => 3, 'label' => 'EXT', 'floor' => 1, 'is_exit' => true, 'is_assembly' => false],
                ['id' => 4, 'label' => 'HAZ', 'floor' => 1, 'is_exit' => false, 'is_assembly' => false],
                ['id' => 5, 'label' => 'OFF', 'floor' => 1, 'is_exit' => false, 'is_assembly' => false],
            ],
            'edges' => [
                ['from' => 1, 'to' => 2, 'distance' => 10.0, 'bidirectional' => true],
                ['from' => 2, 'to' => 3, 'distance' => 15.0, 'bidirectional' => true],
                ['from' => 4, 'to' => 2, 'distance' => 12.0, 'bidirectional' => true],
                ['from' => 1, 'to' => 5, 'distance' => 5.0, 'bidirectional' => true],
            ],
            'hazards' => [
                ['node_id' => 4, 'intensity' => 2.0, 'spread_radius' => 1, 'is_fire' => true],
            ],
            'offline_nodes' => [5],
            'agents' => [
                ['user_id' => 1, 'node_id' => 4, 'status' => 'in_selected_area', 'needs_help' => true],
                ['user_id' => 2, 'node_id' => null, 'status' => 'evacuated_off_campus', 'needs_help' => false],
            ],
            'query_path_from' => 1,
        ];

        $result = $service->executeRustBinary($binary, $payload);

        $this->assertNotNull($result);
        $this->assertSame('success', $result['status']);
        $this->assertSame('danger', $result['zones']['4']);
        $this->assertSame('warning', $result['zones']['2']);
        $this->assertSame('safe', $result['zones']['3']);
        $this->assertSame('sensor_offline', $result['zones']['5']);
        $this->assertTrue($result['reached_exit']);
        $this->assertSame([1, 2, 3], $result['safe_path']);
        $this->assertSame(2, $result['statistics']['total_agents']);
        $this->assertSame(1, $result['statistics']['needs_help_count']);
        $this->assertSame(1, $result['statistics']['evacuated_off_campus_count']);
    }

    public function test_security_helper_blocks_dangerous_uris_and_bounds_inputs(): void
    {
        $this->assertSame('#blocked-uri', SecurityHelper::sanitizeUrl('javascript:alert(1)'));
        $this->assertSame('#blocked-uri', SecurityHelper::sanitizeUrl('JAVASCRIPT:alert(1)'));
        $this->assertSame('#blocked-uri', SecurityHelper::sanitizeUrl('data:text/html;base64,PHNjcmlwdD4='));
        $this->assertSame('#blocked-uri', SecurityHelper::sanitizeUrl('vbscript:msgbox(1)'));
        $this->assertSame('/dashboard', SecurityHelper::sanitizeUrl('/dashboard'));

        $this->assertSame(1, SecurityHelper::sanitizeInt('-50', 1, 4, 1));
        $this->assertSame(1, SecurityHelper::sanitizeInt('99999999999999', 1, 4, 1));
        $this->assertSame('urgent', SecurityHelper::validateEnum('bad', ['alert', 'urgent', 'emergency'], 'urgent'));
        $this->assertSame(255, mb_strlen(SecurityHelper::sanitizeString(str_repeat('A', 500), 255)));
    }
}
