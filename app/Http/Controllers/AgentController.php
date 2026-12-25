<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
class AgentController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $agents = User::query()
            ->where('role', 'User')
            ->withCount('orders')
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', '%'.$search.'%')
                        ->orWhere('mobile', 'like', '%'.$search.'%')
                        ->orWhere('company', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();
        return view('admin.agents', ['agents' => $agents]);
    }

    public function renew(Request $request, User $agent)
    {
        abort_unless($agent->role === 'User', 404);
        $data = $request->validate(['expiry' => ['required', 'date', 'after_or_equal:today']]);
        $agent->update(['expiry' => $data['expiry']]);
        Audit::record('Update Merchant', 'Renewed subscription for merchant mobile '.$agent->mobile.' until '.$data['expiry']);
        return back()->with('success', $agent->name.' is active until '.$data['expiry'].'.');
    }
}
