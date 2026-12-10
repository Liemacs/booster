<div class="grid gap-6 @4xl/main:grid-cols-[18rem_minmax(0,1fr)] @4xl/main:items-start">
    {{-- Rolurile, cu câte conturi are fiecare. --}}
    <section aria-labelledby="roles-title" class="space-y-3">
        <x-ui.heading size="label" id="roles-title">{{ __('demo.access.roles') }}</x-ui.heading>
        <ul role="list" class="grid gap-2 @xl/main:grid-cols-2 @4xl/main:grid-cols-1">
            @foreach ($roles as $role => $info)
                <li wire:key="role-{{ $role }}" class="space-y-2 rounded-lg border bg-card p-4">
                    <x-ui.heading level="3" size="sm">{{ $info['label'] }}</x-ui.heading>
                    <p class="text-sm text-muted-foreground">{{ $info['description'] }}</p>
                    <p class="text-xs tabular-nums text-muted-foreground">{{ trans_choice('demo.users.people', $info['count'], ['count' => $info['count']]) }}</p>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Ce poate face fiecare rol. Doar de citit: drepturile sunt cod, nu se schimbă de aici. --}}
    <x-ui.card :title="__('demo.access.matrix')" :description="__('accounts.matrix_description')" :padded="false">
        <div class="relative overflow-x-auto">
            <table class="w-full min-w-80 text-sm">
                <caption class="sr-only">{{ __('demo.access.matrix') }}</caption>
                <thead>
                    <tr class="border-b text-xs text-muted-foreground">
                        <th scope="col" class="sticky start-0 z-1 bg-card px-5 py-2.5 text-start font-medium">{{ __('demo.access.permission') }}</th>
                        @foreach ($roles as $role => $info)
                            <th scope="col" class="w-24 px-2 py-2.5 text-center font-medium @md/main:w-32">{{ $info['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @foreach ($permissions as $permission => $label)
                        <tr wire:key="permission-{{ $permission }}">
                            <th scope="row" class="sticky start-0 z-1 bg-card py-2.5 ps-5 pe-2 text-start font-normal">{{ $label }}</th>
                            @foreach ($roles as $role => $info)
                                <td class="px-2 py-2.5 text-center" data-role="{{ $role }}" data-permission="{{ $permission }}"
                                    data-granted="{{ $matrix[$role][$permission] ? 'true' : 'false' }}">
                                    <x-tables.cells.boolean :value="$matrix[$role][$permission]" />
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ui.card>
</div>
