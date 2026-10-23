
<h2>Recuperação de palavra-passe — BaobaFac</h2>

<p>Olá, {{ $userName }}!</p>

<p>Para redefinires a tua palavra-passe, acede à rota:</p>

<p>
    <a href="{{ $link['url'] }}">
        Redefinir palavra-passe
    </a>
</p>

<p>O teu token de recuperação é:</p>

<p>{{ $link['token'] }}</p>
