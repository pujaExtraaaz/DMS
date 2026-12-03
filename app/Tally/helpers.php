<?php

if (! function_exists('tally_route')) {
    function tally_route(string $name, mixed $parameters = [], bool $absolute = true): string
    {
        if (! str_starts_with($name, 'books.tally.')) {
            $name = 'books.tally.'.$name;
        }

        return route($name, $parameters, $absolute);
    }
}

if (! function_exists('tally_super_admin')) {
    function tally_super_admin(mixed $user = null): bool
    {
        $user ??= auth()->user();

        if (! $user) {
            return false;
        }

        // Prefer Admin Access helper when available (super-admin or admin.access).
        if ($user instanceof \App\Models\User && method_exists($user, 'hasAdminAccess')) {
            return $user->hasAdminAccess();
        }

        if (class_exists(\App\Support\DmsAccess::class) && $user instanceof \App\Models\User) {
            return \App\Support\DmsAccess::hasAdminAccess($user);
        }

        return method_exists($user, 'hasAnyRole')
            && $user->hasAnyRole(['super-admin', 'client-admin']);
    }
}

if (! function_exists('tally_redirect')) {
    function tally_redirect(string $name, mixed $parameters = []): \Illuminate\Http\RedirectResponse
    {
        return redirect()->to(tally_route($name, $parameters));
    }
}

if (! function_exists('tally_route_has')) {
    function tally_route_has(string $name): bool
    {
        if (! str_starts_with($name, 'books.tally.')) {
            $name = 'books.tally.'.$name;
        }

        return \Illuminate\Support\Facades\Route::has($name);
    }
}

if (! function_exists('books_workspace_active')) {
    function books_workspace_active(): bool
    {
        return \App\Support\BooksWorkspace::active();
    }
}

if (! function_exists('books_show_aside')) {
    function books_show_aside(): bool
    {
        return \App\Support\BooksWorkspace::showAside();
    }
}

