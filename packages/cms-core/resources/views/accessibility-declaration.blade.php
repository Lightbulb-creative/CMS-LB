@extends('cms::layouts.app', [
    'seoTitle' => 'Deklaracja dostępności',
    'seoDescription' => 'Deklaracja dostępności serwisu internetowego zgodnie z ustawą o dostępności cyfrowej stron internetowych i aplikacji mobilnych podmiotów publicznych.',
])

@section('content')
    @php
        $statusLabel = match ($declaration->compliance_status) {
            'compliant' => 'Strona internetowa jest zgodna z ustawą z dnia 4 kwietnia 2019 r. o dostępności cyfrowej stron internetowych i aplikacji mobilnych podmiotów publicznych.',
            'partially_compliant' => 'Strona internetowa jest częściowo zgodna z ustawą z dnia 4 kwietnia 2019 r. o dostępności cyfrowej stron internetowych i aplikacji mobilnych podmiotów publicznych z powodu niezgodności lub wyłączeń wymienionych poniżej.',
            default => 'Strona internetowa jest niezgodna z ustawą z dnia 4 kwietnia 2019 r. o dostępności cyfrowej stron internetowych i aplikacji mobilnych podmiotów publicznych.',
        };
    @endphp

    <article class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
        <h1 id="a11y-deklaracja" class="text-3xl font-bold text-slate-900">Deklaracja dostępności</h1>

        <section id="a11y-wstep" class="mt-6 space-y-4 text-slate-800 leading-relaxed">
            <p>
                <span id="a11y-podmiot" class="font-semibold">{{ $declaration->entity_name }}</span>
                zobowiązuje się zapewnić dostępność swojej strony internetowej zgodnie z przepisami ustawy z dnia 4 kwietnia 2019 r.
                o dostępności cyfrowej stron internetowych i aplikacji mobilnych podmiotów publicznych.
            </p>
            <p>
                Deklaracja dostępności dotyczy strony internetowej:
                <a id="a11y-url" href="{{ $declaration->website_url }}" class="font-semibold text-blue-800 underline">{{ $declaration->website_url }}</a>.
            </p>
            <ul class="list-disc pl-6">
                <li>Data publikacji strony internetowej: <time id="a11y-data-publikacja" datetime="{{ $declaration->published_date }}">{{ $declaration->published_date }}</time></li>
                <li>Data ostatniej istotnej aktualizacji: <time id="a11y-data-aktualizacja" datetime="{{ $declaration->last_updated_date }}">{{ $declaration->last_updated_date }}</time></li>
            </ul>
        </section>

        <section class="mt-8 space-y-3 text-slate-800">
            <h2 class="text-2xl font-bold text-slate-900">Status pod względem zgodności z ustawą</h2>
            <p id="a11y-status">{{ $statusLabel }}</p>

            @if ($declaration->non_compliant_content)
                <h3 class="pt-2 text-lg font-bold text-slate-900">Treści niedostępne / wyłączenia</h3>
                <p class="whitespace-pre-line">{{ $declaration->non_compliant_content }}</p>
            @endif
        </section>

        <section class="mt-8 space-y-3 text-slate-800">
            <h2 class="text-2xl font-bold text-slate-900">Przygotowanie deklaracji w sprawie dostępności</h2>
            <ul class="list-disc pl-6">
                <li>Deklarację sporządzono dnia: <time id="a11y-data-sporzadzenie" datetime="{{ $declaration->preparation_date }}">{{ $declaration->preparation_date }}</time></li>
                <li>Deklarację poddano ostatniemu przeglądowi dnia: <time datetime="{{ $declaration->last_review_date }}">{{ $declaration->last_review_date }}</time></li>
                <li>
                    Metoda oceny:
                    {{ $declaration->preparation_method === 'external_audit' ? 'Badanie przeprowadzone przez podmiot zewnętrzny.' : 'Samoocena przeprowadzona przez podmiot publiczny.' }}
                </li>
            </ul>
        </section>

        <section id="a11y-kontakt" class="mt-8 space-y-3 text-slate-800">
            <h2 class="text-2xl font-bold text-slate-900">Informacje zwrotne i dane kontaktowe</h2>
            <p>
                W przypadku problemów z dostępnością strony internetowej prosimy o kontakt z osobą odpowiedzialną:
            </p>
            <ul class="list-disc pl-6">
                @if ($declaration->coordinator_name)
                    <li>Osoba kontaktowa: <strong id="a11y-osoba">{{ $declaration->coordinator_name }}</strong></li>
                @endif
                @if ($declaration->coordinator_email)
                    <li>E-mail: <a id="a11y-email" href="mailto:{{ $declaration->coordinator_email }}" class="text-blue-800 underline">{{ $declaration->coordinator_email }}</a></li>
                @endif
                @if ($declaration->coordinator_phone)
                    <li>Telefon: <a id="a11y-telefon" href="tel:{{ preg_replace('/[^+\d]/', '', $declaration->coordinator_phone) }}" class="text-blue-800 underline">{{ $declaration->coordinator_phone }}</a></li>
                @endif
            </ul>
            <p class="text-sm text-slate-700">
                Każdy ma prawo do wystąpienia z żądaniem zapewnienia dostępności cyfrowej strony internetowej lub jej elementu,
                a także udostępnienia informacji w alternatywny sposób. Realizacja żądania powinna nastąpić niezwłocznie,
                nie później niż w ciągu 7 dni od dnia wystąpienia z żądaniem.
            </p>
        </section>

        @if ($declaration->architectural_accessibility)
            <section id="a11y-architektura" class="mt-8 space-y-3 text-slate-800">
                <h2 class="text-2xl font-bold text-slate-900">Dostępność architektoniczna</h2>
                <p class="whitespace-pre-line">{{ $declaration->architectural_accessibility }}</p>
            </section>
        @endif

        @if ($declaration->communication_accessibility)
            <section id="a11y-komunikacja" class="mt-8 space-y-3 text-slate-800">
                <h2 class="text-2xl font-bold text-slate-900">Dostępność komunikacyjno-informacyjna</h2>
                <p class="whitespace-pre-line">{{ $declaration->communication_accessibility }}</p>
            </section>
        @endif

        @if ($declaration->mobile_apps_info)
            <section id="a11y-aplikacje" class="mt-8 space-y-3 text-slate-800">
                <h2 class="text-2xl font-bold text-slate-900">Aplikacje mobilne</h2>
                <p class="whitespace-pre-line">{{ $declaration->mobile_apps_info }}</p>
            </section>
        @endif
    </article>
@endsection
