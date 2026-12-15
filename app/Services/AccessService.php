<?php

namespace App\Services;

use App\Models\Page;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

class AccessService
{
    /**
     * Aturan akses:
      *  - master: semua halaman aktif
     *  - departemen full-access (BOD): semua halaman aktif kecuali TKC Reports
      *  - user biasa: halaman shared (tanpa departemen) + halaman departemennya
      *    + halaman tambahan yang di-assign master (user_page_access)
      * TKC Reports otomatis tersedia untuk departemen Operation.
     */
    /** @return Builder<Page> */
    private function accessibleQuery(User $user): Builder
    {
        $query = Page::query()->where('pages.is_active', true);

        if ($user->isMaster()) {
            return $query;
        }

        $extraIds = $user->pages()->pluck('pages.id');

        return $query->where(function (Builder $q) use ($user, $extraIds) {
            $q->where(function (Builder $pageQuery) use ($user, $extraIds): void {
                $pageQuery->where('pages.key', '!=', 'tkc-reports');

                if ($user->hasFullAccess()) {
                    return;
                }

                $pageQuery->where(function (Builder $automaticAccess) use ($user, $extraIds): void {
                    $automaticAccess->whereNull('pages.department_id')
                        ->orWhereIn('pages.id', $extraIds);

                    if ($user->department_id) {
                        $automaticAccess->orWhere('pages.department_id', $user->department_id);
                    }
                });
            })->orWhere(function (Builder $tkcQuery) use ($user, $extraIds): void {
                $tkcQuery->where('pages.key', 'tkc-reports')
                    ->where(function (Builder $accessQuery) use ($user, $extraIds): void {
                        if ($user->department_id !== null) {
                            $accessQuery->where('pages.department_id', $user->department_id);
                        }

                        $accessQuery->orWhereIn('pages.id', $extraIds);
                    });
            });
        });
    }

    /** @return EloquentCollection<int, Page> */
    public function pagesFor(User $user): EloquentCollection
    {
        $explicitPages = $user->pages->keyBy('id');

        return $this->accessibleQuery($user)
            ->orderBy('pages.sort_order')
            ->get(['pages.id', 'pages.department_id', 'pages.key', 'pages.name',
                'pages.description', 'pages.route', 'pages.icon'])
            ->each(function (Page $page) use ($explicitPages, $user): void {
                $page->setAttribute(
                    'access_level',
                    ($user->isMaster()
                        || $this->hasAutomaticEditAccess($user, $page)
                        || $explicitPages->get($page->id)?->pivot->access_level === 'edit')
                        ? 'edit'
                        : 'view',
                );
            });
    }

    public function canAccess(User $user, string $pageKey): bool
    {
        if (! $user->is_active) {
            return false;
        }

        return $this->accessibleQuery($user)->where('pages.key', $pageKey)->exists();
    }

    public function canEdit(User $user, string $pageKey): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isMaster()) {
            return true;
        }

        if (! $this->canAccess($user, $pageKey)) {
            return false;
        }

        if ($pageKey === 'tkc-reports'
            && $user->department_id !== null
            && Page::query()->where('key', $pageKey)->where('department_id', $user->department_id)->exists()) {
            return true;
        }

        return $user->pages()
            ->where('pages.key', $pageKey)
            ->wherePivot('access_level', 'edit')
            ->exists();
    }

    private function hasAutomaticEditAccess(User $user, Page $page): bool
    {
        return $page->key === 'tkc-reports'
            && $user->department_id !== null
            && $page->department_id === $user->department_id;
    }

    /**
     * Replace the user's explicit page grants and editor overrides.
     *
     * @param  list<int>  $pageIds  Pages granted view or edit access.
     * @param  list<int>  $editPageIds  Pages granted edit access.
     */
    /**
     * @param  list<int>  $pageIds
     * @param  list<int>  $editPageIds
     * @return EloquentCollection<int, Page>
     */
    public function sync(User $user, array $pageIds, array $editPageIds = []): EloquentCollection
    {
        $editIds = array_fill_keys($editPageIds, true);
        $pages = Page::query()->whereIn('id', array_unique([...$pageIds, ...$editPageIds]))->get();
        $sync = [];

        foreach ($pages as $page) {
            $isAutomatic = $page->key === 'tkc-reports'
                ? ($page->department_id !== null && $page->department_id === $user->department_id)
                : ($user->hasFullAccess()
                    || $page->department_id === null
                    || $page->department_id === $user->department_id);
            $isEditor = isset($editIds[$page->id]);

            if ($isAutomatic && ! $isEditor) {
                continue;
            }

            $sync[$page->id] = ['access_level' => $isEditor ? 'edit' : 'view'];
        }

        $user->pages()->sync($sync);

        return $this->pagesFor($user);
    }
}
