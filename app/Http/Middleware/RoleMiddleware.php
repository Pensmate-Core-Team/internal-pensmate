<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next,string $role): Response
    {
        if(!$request->user()){
            return redirect()->route('login');
        }
        if ($request->user()->role !== $role){
            return $request->user()->role === 'admin'
            ?redirect()->route('dashboardAdmin')
            :redirect()->route('user.home');
        }
        return $next($request);
        abort(403);
    }   
}
