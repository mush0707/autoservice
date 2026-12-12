<?php

namespace App\Http\Controllers\Clients;

use App\Clients\ClientService;
use App\Http\Requests\Clients\ArchiveRequest;
use App\Http\Requests\Clients\ClientRequest;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;

/** C2, C3: a client's create, edit, archive and restore — each answers back to the page with `flash`. */
final class ClientController
{
    public function __construct(private ClientService $clients) {}

    /**
     * C2: back to the page that asked (the list, or S2's work order form that opened it in place) with the new client's id
     * and its first car's (`car_id`) in `flash`.
     */
    public function store(ClientRequest $request): RedirectResponse
    {
        $client = $this->clients->save(null, $request->client(), $request->user());

        return Flash::saved($client->id, ['car_id' => $client->cars()->value('id')]);
    }

    public function update(ClientRequest $request, Client $client): RedirectResponse
    {
        $this->clients->save($client, $request->client(), $request->user());

        return Flash::saved($client->id);
    }

    public function archive(ArchiveRequest $request, Client $client): RedirectResponse
    {
        $this->clients->setArchived($client, $request->boolean('is_archived'));

        return Flash::saved($client->id);
    }
}
