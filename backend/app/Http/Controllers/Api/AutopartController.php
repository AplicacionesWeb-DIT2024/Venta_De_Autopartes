<?php

namespace App\Http\Controllers\Api;

use App\Models\Autopart;
use App\Support\FotosCloud;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Validation\Rule;
use App\Support\Push;


class AutopartController extends Controller
{

    // Método para mostrar todas las autopartes
    public function index(Request $request)
    {
        // Obtener el parámetro per_page, por defecto 50
        $perPage = $request->input('per_page', 50);

        // Validar que per_page no sea mayor a 100 (seguridad)
        if ($perPage > 100) {
            $perPage = 100;
        }

        // Estas son las columnas que voy a mostrar en el frontend.
        return Autopart::select(
            'id',
            'autoparte',
            'marca',
            'modelo',
            'precio',
            'estado',
            'anioVehiculo',
            'codigo',
            'color',
            'stock',
            'foto',
            'created_at'
        )
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    // Método para mostrar una autoparte específica
    public function show($id)
    {
        return response()->json(Autopart::findOrFail($id)); // Busca la autoparte por ID o lanza una excepción si no se encuentra, y devuelve la autoparte en formato JSON
    }

    // Método para crear una nueva autoparte
    public function store(Request $request)
    {
        $validated = $request->validate([
            'autoparte' => 'required|string|max:255',
            'marca' => 'required|string|max:255',
            'modelo' => 'required|string|max:255',
            'anioVehiculo' => 'required|integer|min:1900|max:' . date('Y'), // Valida que el año del vehículo sea un número entero entre 1900 y el año actual
            'codigo' => 'required|string|max:255|unique:autoparts,codigo', // Valida que el código sea único en la tabla autoparts, ignorando el registro actual en caso de actualización
            'estado' => 'required|string|max:255',
            'precio' => 'required|numeric|min:1|max:5000000',
            'color' => 'required|string|max:255',
            'stock' => 'required|integer|min:1|max:99', // Valida que el stock sea un número entero entre 1 y 99
            'foto' => 'required|array|max:7',
            'foto.*' => 'image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        // Si se suben fotos, las subimos a la nube y guardamos sus rutas en el array de fotos
        if ($request->hasFile('foto')) {
            $fotos = [];
            foreach ($request->file('foto') as $archivo) {
                $fotos[] = FotosCloud::subir($archivo);// Sube la foto y agrega la ruta al array de fotos
            }
            $validated['foto'] = $fotos;
        }

        $autopart = Autopart::create($validated);

        Push::avisar(
            'Nueva autoparte',
            $autopart->marca . ' ' . $autopart->autoparte . ' ya está disponible.',
            '/autoparts/' . $autopart->id
        );

        return response()->json($autopart, 201);
    }

    // Método para actualizar una autoparte
    public function update(Request $request, $id)
    {
        $autopart = Autopart::findOrFail($id); // Busca la autoparte por ID o lanza una excepción si no se encuentra

        $validated = $request->validate([ // Valida los datos de entrada para la actualización de la autoparte
            'autoparte' => 'sometimes|required|string|max:255',
            'marca' => 'sometimes|required|string|max:255',
            'modelo' => 'sometimes|required|string|max:255',
            'anioVehiculo' => 'sometimes|required|integer',
            'codigo' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('autoparts')->ignore($id),
            ],
            'estado' => 'required|string|max:255',
            'precio' => 'required|numeric|min:1|max:5000000',
            'color' => 'sometimes|required|string|max:255',
            'stock' => 'required|integer|min:1|max:99',
            'existing_foto' => 'nullable|array',
            'existing_foto.*' => 'string',
            'foto' => 'nullable|array|max:7',
            'foto.*' => 'image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        unset($validated['foto']);
        unset($validated['existing_foto']);

        $autopart->update($validated); // Actualiza la autoparte con los datos validados

        // Manejo de fotos
        $fotosKeep = $request->input('existing_foto', []) ?? [];
        $fotosAnteriores = is_array($autopart->foto) ? $autopart->foto : [];

        // Eliminar las fotos que ya no se quieran
        foreach ($fotosAnteriores as $fotoAnterior) {
            if (!in_array($fotoAnterior, $fotosKeep)) {
                FotosCloud::borrar($fotoAnterior);
            }
        }

        // Agregar fotos nuevas
        $fotosFinales = $fotosKeep;
        if ($request->hasFile('foto')) {
            foreach ($request->file('foto') as $archivo) {
                $fotosFinales[] = FotosCloud::subir($archivo); // Sube la foto y agrega la ruta al array de fotos finales
            }
        }

        $autopart->foto = $fotosFinales;
        $autopart->save();

        return response()->json($autopart); // Devuelve la autoparte actualizada en formato JSON
    }

    // Método para eliminar una autoparte
    public function destroy($id)
    {
        $autopart = Autopart::findOrFail($id); // Busca la autoparte por ID o lanza un excepción si no se encuentra

        // Eliminar las fotos asociadas del almacenamiento para no dejar archivos huérfanos
        if (is_array($autopart->foto)) {
            foreach ($autopart->foto as $foto) {
                FotosCloud::borrar($foto); // Llama al método borrar de la clase FotosCloud para eliminar la foto del almacenamiento
            }
        }

        $autopart->delete(); // Elimina la autoparte

        return response()->json(null, 204); // Devuelve una respuesta sin contenido con el código de estado 204
    }
}
