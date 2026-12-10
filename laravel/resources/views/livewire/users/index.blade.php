<x-ui.page>
    <x-navigation.tabs variant="pills" url="tab" :selected="$tab" :label="__('menu.users')" :tabs="[
        'people' => ['label' => __('demo.users.tabs.people'), 'icon' => 'users'],
        'roles' => ['label' => __('demo.users.tabs.roles'), 'icon' => 'shield'],
    ]">
        <x-navigation.tab-panel name="people" class="pt-4">
            @livewire(\App\Livewire\Users\UsersTable::class, [], key('users-table'))
        </x-navigation.tab-panel>
        <x-navigation.tab-panel name="roles" class="pt-4">
            @livewire(\App\Livewire\Users\RolePermissions::class, [], key('role-permissions'))
        </x-navigation.tab-panel>
    </x-navigation.tabs>
</x-ui.page>
