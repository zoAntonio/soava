{{-- Informations en liste (libellé à gauche, valeur à droite) pour tous les courriels. Reçoit $lignes : titre => valeur. --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;border:1px solid #e2e8f0;border-radius:8px">
  @foreach ($lignes as $titre => $valeur)
    @continue(blank($valeur))
    <tr>
      <td style="padding:12px 14px;{{ $loop->last ? '' : 'border-bottom:1px solid #e2e8f0;' }}color:#475569;vertical-align:top;width:40%">{{ $titre }}</td>
      <td style="padding:12px 14px;{{ $loop->last ? '' : 'border-bottom:1px solid #e2e8f0;' }}font-weight:700;word-break:break-word">{{ $valeur }}</td>
    </tr>
  @endforeach
</table>
