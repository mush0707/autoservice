<?php

namespace App\Http\Controllers\Service;

use App\Http\Requests\Service\ArchiveRequest;
use App\Http\Requests\Service\GroupRequest;
use App\Http\Requests\Service\LibraryServiceRequest;
use App\Models\Service;
use App\Models\ServiceGroup;
use App\Service\LibraryService;
use Illuminate\Http\RedirectResponse;

/** S9: the services library's groups and works — each answers back to the page with `flash`. */
final class LibraryController
{
    public function __construct(private LibraryService $library) {}

    public function storeGroup(GroupRequest $request): RedirectResponse
    {
        return Flash::saved($this->library->saveGroup(null, $request->validated())->id);
    }

    public function updateGroup(GroupRequest $request, ServiceGroup $group): RedirectResponse
    {
        return Flash::saved($this->library->saveGroup($group, $request->validated())->id);
    }

    public function store(LibraryServiceRequest $request): RedirectResponse
    {
        return Flash::saved($this->library->saveService(null, $request->validated())->id);
    }

    public function update(LibraryServiceRequest $request, Service $service): RedirectResponse
    {
        return Flash::saved($this->library->saveService($service, $request->validated())->id);
    }

    public function archive(ArchiveRequest $request, Service $service): RedirectResponse
    {
        $this->library->setArchived($service, $request->boolean('is_archived'));

        return Flash::saved($service->id);
    }
}
