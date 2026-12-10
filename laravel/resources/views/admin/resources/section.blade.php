{{-- O secțiune a unui formular din admin: titlul și câmpurile ei (App\Admin\Fields\Section). --}}
<x-ui.section :title="$section->title" :description="$section->description" :level="2" :muted="$section->muted">
    <div class="space-y-5">
        @foreach ($section->fields as $field)
            @include('admin.fields.'.$field->type, ['field' => $field])
        @endforeach
    </div>
</x-ui.section>
