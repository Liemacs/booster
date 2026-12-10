{{-- Politica de cookie-uri: pagina de text, cu lista cookie-urilor pusă singură (App\Site\CookieList). --}}
@extends('site.pages.text')

@section('after-text')
    <table>
        <thead>
            <tr>
                @foreach (['name', 'type', 'purpose', 'duration'] as $column)
                    <th scope="col">{{ __('front.cookies.columns.'.$column) }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach (\App\Site\CookieList::rows() as $row)
                <tr><th scope="row">{{ $row['name'] }}</th><td>{{ $row['type'] }}</td><td>{{ $row['purpose'] }}</td><td>{{ $row['duration'] }}</td></tr>
            @endforeach
        </tbody>
    </table>
@endsection
