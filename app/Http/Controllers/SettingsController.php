<?php

namespace App\Http\Controllers;

use App\Actions\Settings\ExportMyData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SettingsController extends Controller
{
    public const TIMEOUTS = [1 => 'Immediately on reopen (1 min)', 5 => '5 minutes', 15 => '15 minutes', 30 => '30 minutes'];

    public function show(Request $request): View
    {
        return view('settings.show', ['hasPin' => (bool) $request->user()->pin_hash, 'timeouts' => self::TIMEOUTS]);
    }

    public function export(Request $request, ExportMyData $export): BinaryFileResponse
    {
        return response()->download($export->handle($request->user()), 'expense-diary-export-'.now()->toDateString().'.zip')->deleteFileAfterSend();
    }

    public function enable(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->pin_hash, 403);
        $data = $request->validate($this->pinRules());

        $user->forceFill(['pin_hash' => Hash::make($data['pin']), 'pin_timeout_minutes' => $data['timeout']])->save();
        $request->session()->put('pin_last_activity', now()->timestamp);

        return back()->with('status', __('PIN enabled.'));
    }

    public function change(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate($this->pinRules() + ['current_pin' => ['required', 'string']]);

        if (! $user->pin_hash || ! Hash::check($data['current_pin'], $user->pin_hash)) {
            return back()->withErrors(['current_pin' => __('Current PIN is wrong.')]);
        }

        $user->forceFill(['pin_hash' => Hash::make($data['pin']), 'pin_timeout_minutes' => $data['timeout']])->save();

        return back()->with('status', __('PIN changed.'));
    }

    public function timeout(Request $request): RedirectResponse
    {
        $data = $request->validate(['timeout' => ['required', Rule::in(array_keys(self::TIMEOUTS))]]);
        $request->user()->forceFill(['pin_timeout_minutes' => $data['timeout']])->save();

        return back()->with('status', __('Lock timeout saved.'));
    }

    // Hides account features only; accounts and linked transactions stay untouched.
    public function accounts(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['accounts_enabled' => $request->boolean('accounts_enabled')])->save();

        return back()->with('status', __('Account tracking saved.'));
    }

    public function modules(Request $request): RedirectResponse
    {
        $keys = ['income_enabled', 'bills_enabled', 'goals_enabled'];
        $request->validate(array_fill_keys($keys, ['sometimes', 'boolean']));
        $request->user()->forceFill(array_map(fn ($v) => (bool) $v, $request->only($keys)))->save();

        return back()->with('status', __('Modules saved.'));
    }

    public function home(Request $request): RedirectResponse
    {
        $data = $request->validate(['home_scope' => ['required', Rule::in($request->user()->household() ? ['personal', 'family'] : ['personal'])]]);
        $request->user()->forceFill($data)->save();

        return back()->with('status', __('Home page saved.'));
    }

    public function disable(Request $request): RedirectResponse
    {
        $user = $request->user();
        $current = (string) $request->validate(['current' => ['required', 'string']])['current'];

        if (! $user->pin_hash || ! (Hash::check($current, $user->pin_hash) || Hash::check($current, $user->password))) {
            return back()->withErrors(['current' => __('Wrong PIN or password.')]);
        }

        $user->forceFill(['pin_hash' => null])->save();

        return back()->with('status', __('PIN disabled.'));
    }

    private function pinRules(): array
    {
        return [
            'pin' => ['required', 'digits:4', 'confirmed'],
            'timeout' => ['required', Rule::in(array_keys(self::TIMEOUTS))],
        ];
    }
}
