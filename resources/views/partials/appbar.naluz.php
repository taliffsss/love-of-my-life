<header class="topbar">
  <div class="container">
    @include('partials.brand')
    <nav aria-label="Main" class="hide-sm">
      <a href="/dashboard">Your pages</a>
      <a href="/account/billing">Billing</a>
      @if ($user !== null && $user->is_admin)
      <a href="/admin">Admin</a>
      @endif
    </nav>
    <span class="spacer"></span>
    @if ($user !== null)
    @php $avatar = app(\App\Services\PhotoStorage::class)->url($user->avatar_disk, $user->avatar_path); @endphp
    <a class="me" href="/account" title="Your profile" aria-label="Your profile">
      @if ($avatar !== null)<img class="avatar avatar-sm" src="{{ $avatar }}" alt="" width="30" height="30" />@else<span class="avatar avatar-sm" aria-hidden="true">{{ mb_strtoupper(mb_substr((string) $user->name, 0, 1)) }}</span>@endif
      <span class="who">{{ $user->email }}</span>
    </a>
    <form class="hide-sm" method="post" action="/logout">
      @csrf
      <button class="btn btn-ghost btn-sm" type="submit">Sign out</button>
    </form>
    {{-- phones: the bar has no room for the links, so they and "Sign out" are here --}}
    <details class="app-menu">
      <summary class="icon-btn" aria-label="Menu"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></summary>
      <div class="app-menu-panel">
        <nav aria-label="Main">
          <a href="/dashboard">Your pages</a>
          <a href="/account/billing">Billing</a>
          @if ($user->is_admin)
          <a href="/admin">Admin</a>
          @endif
          <a href="/account">Profile</a>
        </nav>
        <form method="post" action="/logout">
          @csrf
          <button type="submit">Sign out</button>
        </form>
      </div>
    </details>
    @endif
  </div>
</header>
