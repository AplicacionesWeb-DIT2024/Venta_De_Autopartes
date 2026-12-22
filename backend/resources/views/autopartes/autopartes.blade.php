<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Autopartes</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f4f7fb;
            color: #1f2937;
        }

        .page-header {
            background: linear-gradient(135deg, #1e3a5f 0%, #2b6cb0 100%);
            color: #fff;
            border-radius: 16px;
            padding: 28px 32px;
            box-shadow: 0 10px 24px rgba(30, 58, 95, 0.18);
        }

        .page-header h1 {
            margin: 0;
            font-weight: 700;
            font-size: 2rem;
        }

        .page-header p {
            margin: 4px 0 0;
            opacity: .9;
        }

        .content-card {
            background: #fff;
            border: 0;
            border-radius: 16px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
            overflow: hidden;
        }

        .table thead th {
            border-top: 0;
            border-bottom: 0;
            background: #f8fafc;
            color: #475569;
            font-size: .85rem;
            text-transform: uppercase;
            letter-spacing: .04em;
            white-space: nowrap;
        }

        .table td {
            vertical-align: middle;
        }

        .price {
            font-weight: 600;
            color: #166534;
            white-space: nowrap;
        }

        .stock-badge {
            display: inline-block;
            min-width: 42px;
            padding: 4px 10px;
            border-radius: 999px;
            background: #e0f2fe;
            color: #075985;
            font-weight: 600;
            text-align: center;
        }

        .actions .btn {
            margin: 2px 4px 2px 0;
        }

        .btn {
            border-radius: 8px;
        }

        .empty-state {
            padding: 40px 16px;
            color: #64748b;
        }
    </style>
</head>

<body>
    <div class="container py-4 py-md-5">
        <div class="page-header mb-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                <div>
                    <h1>Listado de autopartes</h1>
                    <p>Gestioná el catálogo de productos disponibles.</p>
                </div>
                <div class="mt-3 mt-md-0 text-md-right">
                    <p class="mb-1"><strong>Usuario:</strong> {{ Auth::user()->name }}</p>
                    <p class="mb-2">
                        <strong>Rol:</strong>
                        <span
                            class="badge badge-light">{{ Auth::user()->role == 'Empleado' ? 'Empleado' : 'Cliente' }}</span>
                    </p>
                    @auth
                        <a href="{{ route('logout') }}" class="btn btn-outline-light btn-sm"
                            onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                            Cerrar sesión
                        </a>
                        <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                            @csrf
                        </form>
                    @endauth
                </div>
            </div>
        </div>

        <div class="content-card">
            <div
                class="d-flex flex-column flex-md-row justify-content-between align-items-md-center p-3 p-md-4 border-bottom">
                <div>
                    <h5 class="mb-1">Autopartes</h5>
                    <small class="text-muted">{{ $autoparts->count() }}
                        {{ $autoparts->count() == 1 ? 'producto' : 'productos' }}</small>
                </div>
                <div class="mt-3 mt-md-0">
                    @if(Auth::check() && Auth::user()->role == 'Empleado')
                        <a href="{{ route('autopartes.create') }}" class="btn btn-primary">Agregar nueva autoparte</a>
                    @endif
                    @if (Auth::check() && Auth::user()->role != 'Empleado')
                        <a href="{{ route('carrito.index')}}" class="btn btn-primary">Ir al carrito</a>
                        <a href="{{ route('pedidos.index')}}" class="btn btn-outline-secondary">Mis pedidos</a>
                    @endif
                </div>
            </div>


            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Autoparte</th>
                            <th>Marca</th>
                            <th>Modelo</th>
                            <th>Año</th>
                            <th>Stock</th>
                            <th>Precio</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if ($autoparts->isEmpty())
                            <tr>
                                <td colspan="7" class="text-center empty-state">No hay autopartes disponibles</td>
                            </tr>
                        @else
                            @foreach ($autoparts as $autopart)
                                <tr>

                                    <td><strong>{{ $autopart->autoparte }}</strong></td>
                                    <td>{{ $autopart->marca }}</td>
                                    <td>{{ $autopart->modelo }}</td>
                                    <td>{{ $autopart->anioVehiculo }}</td>
                                    <td><span class="stock-badge">{{ $autopart->stock }}</span></td>
                                    <td class="price">$ {{ number_format($autopart->precio, 0, ',', '.') }}</td>
                                    <td class="actions">
                                        <a href="{{ route('autopartes.show', $autopart->id) }}" class="btn btn-info btn-sm">Ver
                                            Detalles</a>
                                        @if(Auth::check() && Auth::user()->role == 'Empleado')
                                            <a href="{{ route('autopartes.edit', $autopart->id) }}"
                                                class="btn btn-warning btn-sm">Editar</a>
                                        @endif
                                        @if(Auth::check() && Auth::user()->role == 'Empleado')
                                            <button class="btn btn-danger btn-sm" data-toggle="modal" data-target="#deleteModal"
                                                data-id="{{ $autopart->id }}">Eliminar</button>
                                        @endif
                                        @if(Auth::check() && Auth::user()->role != 'Empleado')
                                            <form action="{{ route('carrito.store') }}" method="POST" style="display: inline;">
                                                @csrf
                                                <input type="hidden" name="autopart_id" value="{{ $autopart->id }}">
                                                <button type="submit" class="btn btn-success btn-sm">Agregar al Carrito</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal de Confirmación de Eliminación -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel">Confirmar Eliminación</h5>
                    <button type="button" class="close" id="btnCerrarModal" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    ¿Seguro que desea eliminar esta autoparte?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="btnCancelarEliminar"
                        data-dismiss="modal">Cancelar</button>
                    <form id="deleteForm" method="POST" action="">
                        @csrf
                        @method('DELETE')
                        <button type="submit" id="btnConfirmarEliminar" class="btn btn-danger">Eliminar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

    <script>
        (function () {
            var submitting = false;
            var $modal = $('#deleteModal');
            var form = document.getElementById('deleteForm');
            var btnConfirmar = document.getElementById('btnConfirmarEliminar');
            var btnCancelar = document.getElementById('btnCancelarEliminar');
            var btnCerrar = document.getElementById('btnCerrarModal');
            var textoOriginal = btnConfirmar ? btnConfirmar.innerHTML : 'Eliminar';

            var pageActions = document.querySelectorAll('table .btn, table a.btn, a[href="{{ route('autopartes.create') }}"]');
            // Deshabilita los botones de acción mientras se está eliminando una autoparte.
            function setPageActionsDisabled(disabled) {
                pageActions.forEach(function (el) {
                    if (el.tagName === 'A') {
                        if (disabled) {
                            el.dataset.href = el.getAttribute('href');
                            el.removeAttribute('href');
                            el.classList.add('disabled');
                            el.style.pointerEvents = 'none';
                            el.setAttribute('aria-disabled', 'true');
                        } else {
                            if (el.dataset.href) el.setAttribute('href', el.dataset.href);
                            el.classList.remove('disabled');
                            el.style.pointerEvents = '';
                            el.removeAttribute('aria-disabled');
                        }
                    } else {
                        el.disabled = disabled;
                    }
                });
            }

            // Configurar acción y resetear el estado del botón al abrir el modal
            $modal.on('show.bs.modal', function (event) {
                var button = $(event.relatedTarget);
                var id = button.data('id');
                var action = '{{ route("autopartes.destroy", ":id") }}'.replace(':id', id);
                form.setAttribute('action', action);

                submitting = false;
                if (btnConfirmar) { btnConfirmar.disabled = false; btnConfirmar.innerHTML = textoOriginal; }
                if (btnCancelar) btnCancelar.disabled = false;
                if (btnCerrar) btnCerrar.disabled = false;
            });

            // No permitir cerrar mientras se está eliminando
            $modal.on('hide.bs.modal', function (e) {
                if (submitting) e.preventDefault();
            });

            form.addEventListener('submit', function (e) {
                if (submitting) { e.preventDefault(); return; }
                submitting = true;
                if (btnConfirmar) {
                    btnConfirmar.disabled = true;
                    btnConfirmar.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Eliminando...';
                }
                if (btnCancelar) btnCancelar.disabled = true;
                if (btnCerrar) btnCerrar.disabled = true;
            });
        })();       
    </script>
</body>

</html>