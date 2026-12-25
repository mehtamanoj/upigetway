<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
class DeveloperController extends Controller
{
    public function __invoke(Request $request)
    {
        abort_if($request->user()->isAdmin(), 404);
        return view('developers');
    }
}
