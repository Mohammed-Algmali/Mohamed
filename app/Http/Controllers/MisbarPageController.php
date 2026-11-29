<?php

namespace App\Http\Controllers;

use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use App\Models\Brand;
use App\Models\Workspace;

class MisbarPageController extends Controller
{
    private const WORKSPACE_VIEWS = [
        'brain' => ['view' => 'misbar.workspace.brain', 'active' => 'brain'],
        'brand' => ['view' => 'misbar.workspace.brand-dna', 'active' => 'brand'],
        'brand_report' => ['view' => 'misbar.workspace.brand-report', 'active' => 'brand_report'],
        'radar_audience' => ['view' => 'misbar.workspace.radar-audience', 'active' => 'radar_audience'],
        'competitors' => ['view' => 'misbar.workspace.competitors', 'active' => 'competitors'],
        'strategy' => ['view' => 'misbar.workspace.strategy', 'active' => 'strategy'],
        'studio' => ['view' => 'misbar.workspace.content-studio', 'active' => 'studio'],
        'planner' => ['view' => 'misbar.workspace.content-calendar', 'active' => 'planner'],
        'analytics' => ['view' => 'misbar.workspace.analytics', 'active' => 'analytics'],
        'voice_rescue' => ['view' => 'misbar.workspace.voice-rescue', 'active' => 'voice_rescue'],
        'admin' => ['view' => 'misbar.workspace.plan-management', 'active' => 'admin'],
    ];

    public function register(): View
    {
        return view('auth.register', ['routes' => $this->clientRoutes()]);
    }

    public function login(): View
    {
        return view('auth.login', ['routes' => $this->clientRoutes()]);
    }

    public function workspace(string $unit = 'brain'): View
    {
        abort_unless(isset(self::WORKSPACE_VIEWS[$unit]), 404);

        $data = [
            'activeUnit' => self::WORKSPACE_VIEWS[$unit]['active'],
            'routes' => $this->clientRoutes(),
        ];

        if ($unit === 'brand_report') {
            $workspace = Workspace::query()->firstOrFail();

            $brand = Brand::query()
                ->where('workspace_id', $workspace->id)
                ->first();

            // التقرير يستقبل البيانات المعتمدة فقط.
            $data['approvedProfile'] = $brand?->approved_profile ?? [];

        } elseif ($unit === 'brand') {
            $user = Auth::user();

            $data['brand'] = null;

            if ($user && $user->workspace_id) {
                $data['brand'] = Brand::query()
                    ->where('workspace_id', $user->workspace_id)
                    ->first();
            }
        }

        return view(self::WORKSPACE_VIEWS[$unit]['view'], $data);
    }

    private function clientRoutes(): array
    {
        return [
            'register' => route('register'),
            'login' => route('login'),
            'workspace' => route('workspace'),
            'units' => [
                'brain' => route('workspace.brain'),
                'brand' => route('brand-dna.edit'),
                'brand_report' => route('brand-report.show'),
                'radar_audience' => route('market-radar.index'),
                'competitors' => route('workspace.competitors'),
                'strategy' => route('workspace.strategy'),
                'studio' => route('content.create'),
                'planner' => route('content.calendar'),
                'analytics' => route('analytics.dashboard'),
                'voice_rescue' => route('voice-rescue.index'),
                'admin' => route('workspace.admin'),
            ],
        ];
    }
}
