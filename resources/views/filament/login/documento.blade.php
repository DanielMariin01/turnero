{{-- Login por número de documento. Diseño copiado del portal corporativo (login dividido: imagen + formulario). --}}
<div>
<style>
    @font-face { font-family: 'Asap'; font-weight: 400; font-style: normal; font-display: swap; src: url('{{ asset('fonts/asap/asap-latin-400-normal.woff2') }}') format('woff2'); }
    @font-face { font-family: 'Asap'; font-weight: 600; font-style: normal; font-display: swap; src: url('{{ asset('fonts/asap/asap-latin-600-normal.woff2') }}') format('woff2'); }
    @font-face { font-family: 'Asap'; font-weight: 700; font-style: normal; font-display: swap; src: url('{{ asset('fonts/asap/asap-latin-700-normal.woff2') }}') format('woff2'); }

    .login-fondo {
        --primario: #5B6BB1; --secundario: #00A09B; --acento: #587EAC;
        --celeste: #E1EEFF; --texto: #898989; --texto-suave: #7A7A7A; --tinta: #3E4043;
        position: fixed; inset: 0; z-index: 50; overflow: auto;
        display: flex; align-items: center; justify-content: center; padding: 1rem;
        background: var(--celeste);
        font-family: 'Asap', ui-sans-serif, system-ui, sans-serif; font-size: 14px; line-height: 20px; color: var(--texto);
    }
    .login-fondo *, .login-fondo *::before, .login-fondo *::after { box-sizing: border-box; }
    .login-decor { position: absolute; inset: 0; overflow: hidden; pointer-events: none; }
    .login-blob { position: absolute; background: rgba(255,255,255,.55); filter: blur(64px); }
    .login-icono { position: absolute; user-select: none; }

    .login-contenedor { position: relative; z-index: 10; width: 100%; max-width: 48rem; }
    .login-tarjeta { overflow: hidden; border-radius: 8px; background: var(--primario); box-shadow: 0 2px 4px 2px rgba(0,0,0,.09); }
    .login-ilustracion { display: none; position: relative; }
    .login-ilustracion > div { position: absolute; inset: 0; animation: login-slide-in-left .5s ease both; }
    .login-ilustracion img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .login-panel { display: flex; justify-content: center; width: 100%; padding: 1.5rem; border-radius: 8px; background: #fff; }
    .login-panel-interior { display: flex; flex-direction: column; width: 100%; max-width: 24rem; }
    .login-logo { display: block; width: 33.333%; height: auto; margin: 0 auto .5rem; }
    .login-bienvenida { margin: 0 0 1.25rem; text-align: center; font-size: 14px; color: var(--texto); }
    .login-etiqueta { display: block; margin-bottom: .375rem; font-size: 14px; font-weight: 500; color: var(--tinta); }
    .login-campo { position: relative; }
    .login-campo svg { position: absolute; left: .75rem; top: 50%; width: 20px; height: 20px; transform: translateY(-50%); color: var(--texto-suave); pointer-events: none; }
    .login-input {
        width: 100%; padding: .625rem 1rem .625rem 2.5rem; border: 2px solid #aab2d6; border-radius: 6px; background: #fff;
        font: inherit; font-size: 14px; color: var(--tinta); box-shadow: 0 1px 2px rgba(0,0,0,.05);
    }
    .login-input::placeholder { color: var(--texto-suave); }
    .login-input:focus { outline: none; border-color: var(--primario); box-shadow: 0 0 0 1px var(--primario); }
    .login-error { margin: .375rem 0 0; font-size: 12px; line-height: 16px; color: #dc2626; }
    .login-acciones { display: flex; justify-content: center; padding-top: 1rem; }
    .login-boton {
        min-width: 210px; padding: .625rem 1.25rem; border: 2px solid var(--primario); border-radius: 8px; background: transparent; cursor: pointer;
        font: inherit; font-size: 14px; font-weight: 600; color: var(--primario); transition: background-color .3s, color .3s;
    }
    .login-boton:hover { background: var(--primario); color: #fff; }
    .login-boton:disabled { opacity: .6; cursor: default; }

    @keyframes login-slide-in-left { 0% { transform: translateX(-100%); opacity: 0; } 100% { transform: translateX(0); opacity: 1; } }
    @media (min-width: 959px) {
        .login-tarjeta { display: flex; align-items: stretch; }
        .login-ilustracion { display: block; width: 50%; }
        .login-panel { width: 50%; }
    }
    @media (prefers-reduced-motion: reduce) { .login-ilustracion > div { animation: none; } }
</style>

<div class="login-fondo">
    <div class="login-decor" aria-hidden="true">
        <span class="login-blob" style="top:-8rem;left:-8rem;width:26rem;height:26rem;border-radius:60% 40% 30% 70% / 60% 30% 70% 40%"></span>
        <span class="login-blob" style="top:-6rem;right:-7rem;width:22rem;height:22rem;border-radius:40% 60% 70% 30% / 40% 50% 60% 50%;background:rgba(255,255,255,.5)"></span>
        <span class="login-blob" style="bottom:-8rem;left:-6rem;width:24rem;height:24rem;border-radius:50% 50% 30% 70% / 50% 70% 30% 50%;background:rgba(255,255,255,.5)"></span>
        <span class="login-blob" style="bottom:-7rem;right:-8rem;width:28rem;height:28rem;border-radius:70% 30% 50% 50% / 30% 60% 40% 70%"></span>
        @include('partials.login-iconos-salud')
    </div>

    <div class="login-contenedor">
        <div class="login-tarjeta">
            <aside class="login-ilustracion">
                <div><img src="{{ asset('imagenes/login/imagenLogin.png') }}" alt=""></div>
            </aside>

            <main class="login-panel">
                <div class="login-panel-interior">
                    <img class="login-logo" src="{{ asset('imagenes/login/logo2.png') }}" alt="Clínica Central del Eje">

                    <p class="login-bienvenida">Bienvenido, por favor ingresar su número de documento.</p>

                    <form wire:submit="authenticate">
                        <label class="login-etiqueta" for="cedula">Usuario</label>
                        <div class="login-campo">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4Zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4Z"/></svg>
                            <input id="cedula" class="login-input" type="text" inputmode="numeric" autocomplete="username"
                                   placeholder="Número de documento" wire:model="data.cedula" autofocus required>
                        </div>
                        @error('data.cedula')
                            <p class="login-error">{{ $message }}</p>
                        @enderror

                        @if ($requierePassword)
                            <label class="login-etiqueta" for="password" style="margin-top:.75rem">Contraseña</label>
                            <div class="login-campo">
                                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18 8h-1V6a5 5 0 0 0-10 0v2H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V10a2 2 0 0 0-2-2Zm-6 9a2 2 0 1 1 0-4 2 2 0 0 1 0 4Zm3.1-9H8.9V6a3.1 3.1 0 0 1 6.2 0v2Z"/></svg>
                                <input id="password" class="login-input" type="password" autocomplete="current-password"
                                       placeholder="••••••••" wire:model="data.password" autofocus required>
                            </div>
                            @error('data.password')
                                <p class="login-error">{{ $message }}</p>
                            @enderror
                        @endif

                        <div class="login-acciones">
                            <button type="submit" class="login-boton" wire:loading.attr="disabled" wire:target="authenticate">
                                <span wire:loading.remove wire:target="authenticate">Login</span>
                                <span wire:loading wire:target="authenticate">Ingresando…</span>
                            </button>
                        </div>
                    </form>
                </div>
            </main>
        </div>
    </div>
</div>
</div>
