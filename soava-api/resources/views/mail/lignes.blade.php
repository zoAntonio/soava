{{-- Informations en liste à puces pour tous les courriels. Reçoit $lignes : titre => valeur. --}}
<ul style="margin:0 0 20px;padding:0 0 0 20px">
  @foreach ($lignes as $titre => $valeur)
    @continue(blank($valeur))
    <li style="margin:0 0 10px;overflow-wrap:anywhere;word-break:break-word"><strong>{{ $titre }}</strong> : {{ $valeur }}</li>
  @endforeach
</ul>
