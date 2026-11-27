@extends('admin.partials.master')
@section('admin_content')
<div class="console-shell container-fluid">
    @include('admin.console._styles')
    <style>
        .console-team-summary { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:.75rem; }
        .console-team-summary__level,.console-team-summary__total { border:1px solid var(--console-line); border-radius:.8rem; background:#fff; padding:1rem; text-align:center; }
        .console-team-summary__level span,.console-team-summary__total span { display:block; color:var(--console-muted); }
        .console-team-summary__level strong { display:block; font-size:1.7rem; color:var(--console-forest); }
        .console-team-summary__total { grid-column:1/-1; }
        .console-team-summary__total strong { display:block; font-size:1.65rem; color:var(--console-forest); }
        .console-team-tabs { display:flex; gap:.5rem; padding:.25rem; margin:1rem 0; border-radius:.7rem; background:#edf0f5; }
        .console-team-tabs a { flex:1; text-align:center; padding:.65rem .4rem; border-radius:.5rem; color:#4c5863; text-decoration:none; }
        .console-team-tabs a[aria-current="page"] { background:#fff; color:var(--console-forest); font-weight:600; box-shadow:0 1px 4px rgba(0,0,0,.08); }
        .console-team-member { border:1px solid var(--console-line); border-radius:.85rem; background:#fff; padding:1rem; margin-bottom:.8rem; }
        .console-team-member__top { display:flex; justify-content:space-between; gap:1rem; }
        .console-team-member__top h3 { font-size:1.1rem; margin:0; }
        .console-team-member__meta { color:var(--console-muted); margin-top:.2rem; }
        .console-team-member__investment { border-radius:.65rem; background:var(--console-wash); color:var(--console-forest); padding:.75rem; margin:.8rem 0; }
        .console-team-member__investment span { display:block; color:var(--console-muted); }
        .console-team-products { list-style:none; padding:0; margin:.35rem 0 0; }
        .console-team-products li { display:flex; justify-content:space-between; gap:.8rem; padding:.5rem .65rem; margin-top:.35rem; border-radius:.5rem; background:#fbf2dc; }
        @media(max-width:460px) { .console-team-summary { gap:.4rem; } .console-team-summary__level { padding:.65rem .3rem; } .console-team-summary__level strong { font-size:1.4rem; } .console-team-member__top { flex-direction:column; } }
    </style>
    <header class="console-heading">
        <div>
            <h2>Équipe de {{ $owner->name ?? $owner->username ?? $owner->phone ?? 'l’utilisateur' }}</h2>
            <p>{{ $owner->phone ?? 'Téléphone non renseigné' }} · Code : {{ $owner->ref_id ?? '—' }}</p>
        </div>
        <a href="{{ route('admin.console.users.show',$owner->id) }}" class="btn btn-outline-secondary">Retour à la fiche</a>
    </header>

    <section class="console-team-summary" aria-label="Statistiques de l’équipe">
        @foreach([1,2,3] as $teamLevel)
            <div class="console-team-summary__level"><strong>{{ number_format($levelCounts[$teamLevel],0,',',' ') }}</strong><span>Niveau {{ $teamLevel }}</span></div>
        @endforeach
        <div class="console-team-summary__total"><span>Total investi par l’équipe</span><strong>{{ price($totalInvested) }}</strong></div>
        <div class="console-team-summary__total">
            <span>Commissions enregistrées par niveau</span>
            <strong>{{ price((float)$commissionTotals->get('first',0) + (float)$commissionTotals->get('second',0) + (float)$commissionTotals->get('third',0)) }}</strong>
            <small class="text-muted">N1 {{ price($commissionTotals->get('first',0)) }} · N2 {{ price($commissionTotals->get('second',0)) }} · N3 {{ price($commissionTotals->get('third',0)) }}</small>
        </div>
    </section>

    <nav class="console-team-tabs" aria-label="Choisir un niveau">
        @foreach([1,2,3] as $teamLevel)
            <a href="{{ route('admin.console.users.team',[$owner->id,'level'=>$teamLevel]) }}" @if($level === $teamLevel) aria-current="page" @endif>
                Niv. {{ $teamLevel }} ({{ number_format($levelCounts[$teamLevel],0,',',' ') }})
            </a>
        @endforeach
    </nav>

    <section aria-label="Membres du niveau {{ $level }}">
        @forelse($members as $member)
            <article class="console-team-member">
                <div class="console-team-member__top">
                    <div>
                        <h3>{{ $member->name ?? $member->username ?? 'Compte utilisateur' }}</h3>
                        <div class="console-team-member__meta">{{ $member->phone ?? 'Téléphone non renseigné' }} · {{ $member->admin_country }}</div>
                        <div class="console-team-member__meta">Code : {{ $member->ref_id ?? '—' }} · Parrain : {{ $member->ref_by ?? '—' }}</div>
                        <div class="console-team-member__meta">Inscrit le {{ $member->created_at?->format('d/m/Y') ?? '—' }}</div>
                    </div>
                    <div class="text-md-right">
                        <span class="badge {{ ($member->status ?? '') === 'active' && ($member->ban_unban ?? 'unban') !== 'ban' ? 'badge-success' : 'badge-danger' }}">
                            {{ ($member->status ?? '') === 'active' && ($member->ban_unban ?? 'unban') !== 'ban' ? 'Actif' : 'Banni' }}
                        </span>
                        @if($member->is_promoter)<span class="badge badge-info">Promoteur</span>@endif
                        <div class="mt-2"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.console.users.show',$member->id) }}">Ouvrir la fiche</a></div>
                    </div>
                </div>
                <div class="console-team-member__investment"><span>Total investi</span><strong>{{ price($member->admin_invested) }}</strong></div>
                <strong>Produits achetés</strong>
                @if($member->admin_purchases->isNotEmpty())
                    <ul class="console-team-products">
                        @foreach($member->admin_purchases as $purchase)
                            <li>
                                <span>{{ data_get($purchase,'package.name',data_get($purchase,'package_name','Produit')) }}@if($purchase->is_admin_gift)<small class="d-block text-muted">Offert</small>@endif</span>
                                <span class="text-right">{{ price($purchase->amount ?? 0) }}<small class="d-block text-muted">{{ $purchase->status ?? '—' }}</small></span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="console-empty mt-2">Aucun produit acheté.</div>
                @endif
            </article>
        @empty
            <div class="console-empty">Aucun filleul trouvé au niveau {{ $level }}.</div>
        @endforelse
    </section>
    @if($members->hasPages())<div class="mt-2">{{ $members->appends(request()->query())->links('pagination::bootstrap-4') }}</div>@endif
</div>
@endsection
