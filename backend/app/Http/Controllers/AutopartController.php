<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Autopart;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule; // Importa la clase Rule para validar reglas de unicidad en la actualización de autopartes
use App\Support\FotosCloud; // Importa la clase FotosCloud para manejar la subida y eliminación de fotos en la nube
use App\Support\Push;

class AutopartController extends Controller
{
    public function index()
    {
        $autoparts = Autopart::orderBy('created_at', 'desc')->get(); // Obtiene todas las autopartes ordenadas por fecha de creación en orden descendente
        return view('autopartes.autopartes', compact('autoparts')); // Retorna la vista con la lista de autopartes
    }

    public function create()
    {
        return view('autopartes.create'); // Retorna la vista para crear un nuevo autoparte
    }

    // Almacena una nueva autoparte
    public function store(Request $request)
    {
        // Limpiar puntos del precio para que pase la validación
        if ($request->filled('precio')) {
            $request->merge([
                'precio' => str_replace('.', '', $request->precio)
            ]);
        }

        $validated = $request->validate(
            [
                'autoparte' => 'required|string|max:255',
                'marca' => 'required|string|max:255',
                'modelo' => 'required|string|max:255',
                'anioVehiculo' => 'required|integer|min:1900|max:' . date('Y'),
                'codigo' => 'required|string|max:255|unique:autoparts,codigo', // Acá no usa Rule porque es una creación, no una actualización
                'estado' => 'required|string|max:255',
                'precio' => 'required|numeric|min:1|max:5000000',
                'color' => 'required|string|max:255',
                'stock' => 'required|integer|min:0|max:99',
                'foto' => 'required|array|min:1|max:5', // Asegura que se suba al menos una foto y no más de cinco
                'foto.*' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048'
            ],
            $this->mensajesValidacion(),
            $this->atributosValidacion()
        );

        $fotoPaths = [];

        if ($request->hasFile('foto')) {
            foreach ($request->file('foto') as $file) {
                if ($file->isValid()) {
                    $fotoPaths[] = FotosCloud::subir($file); // Sube la foto y agrega la ruta al array de fotos finales
                }
            }
        }

        $validated['foto'] = $fotoPaths;
        $autopart = Autopart::create($validated);

        try {
            Push::avisar(
                'Nueva autoparte',
                $autopart->marca . ' ' . $autopart->autoparte . ' ya está disponible.',
                '/autoparts/' . $autopart->id
            );
        } catch (\Throwable $e) {
            file_put_contents(
                'php://stderr',
                'PUSH_ERROR: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() . PHP_EOL
            );
        }

        return redirect()->route('autopartes.index')->with('success', 'Autoparte creada exitosamente.');
    }

    public function show($id)
    {
        $autopart = Autopart::findOrFail($id); // Busca la autoparte por su ID o lanza un error 404 si no se encuentra
        return view('autopartes.producto', compact('autopart')); // Retorna la vista para mostrar los detalles de la autoparte
    }

    public function edit($id)
    {
        $autopart = Autopart::findOrFail($id); // Busca la autoparte por su ID o lanza un error 404 si no se encuentra
        return view('autopartes.edit', compact('autopart')); // Retorna la vista para editar la autoparte
    }

    public function update(Request $request, $id)
    {
        // Limapiar puntos del precio para que pase la validación
        if ($request->filled('precio')) {
            $request->merge([
                'precio' => str_replace('.', '', $request->precio)
            ]);
        }

        $autopart = Autopart::findOrFail($id); // Busca la autoparte por su ID o lanza un error 404 si no se encuentra

        $validated = $request->validate(
            [
                'autoparte' => 'required|string|max:255',
                'marca' => 'required|string|max:255',
                'modelo' => 'required|string|max:255',
                'anioVehiculo' => 'required|integer|min:1900|max:' . date('Y'),
                'codigo' => ['required', 'string', 'max:255', Rule::unique('autoparts')->ignore($id)], // Asegura que el código sea único, ignorando el registro actual
                'estado' => 'required|string|max:255',
                'precio' => 'required|numeric|min:1|max:5000000',
                'color' => 'required|string|max:255',
                'stock' => 'required|integer|min:0|max:99',
                'foto' => 'nullable|array|max:5',
                'foto.*' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
            ],
            $this->mensajesValidacion(),
            $this->atributosValidacion()
        );

        if ($request->hasFile('foto')) {
            //Borrar fotos anteriores
            $anteriores = $autopart->foto;
            if (is_array($anteriores)) {
                foreach ($anteriores as $ruta) {
                    FotosCloud::borrar($ruta); // Llama al método borrar de la clase FotosCloud para eliminar la foto del almacenamiento
                }
            } elseif (!empty($anteriores)) {
                FotosCloud::borrar($anteriores);
            }

            $fotoPaths = [];

            foreach ($request->file('foto') as $file) {
                if ($file->isValid()) {
                    $fotoPaths[] = FotosCloud::subir($file);
                }
            }
            $validated['foto'] = $fotoPaths;
        } else {
            unset($validated['foto']); // conservar las existentes
        }

        $autopart->update($validated); // Actualiza la autoparte con los datos validados

        return redirect()->route('autopartes.index')->with('success', 'Autoparte actualizada exitosamente.');
    }

    public function destroy($id)
    {
        $autopart = Autopart::findOrFail($id); // Busca la autoparte por su ID o lanza un error 404 si no se encuentra

        if (is_array($autopart->foto)) {
            foreach ($autopart->foto as $foto) {
                FotosCloud::borrar($foto); // Llama al método borrar de la clase FotosCloud para eliminar la foto del almacenamiento
            }
        }

        $autopart->delete(); // Elimina la autoparte

        return redirect()->route('autopartes.index')->with('success', 'Autoparte eliminada exitosamente.');
    }

    private function mensajesValidacion(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'string' => 'El campo :attribute debe ser texto.',
            'integer' => 'El campo :attribute debe ser un número entero.',
            'numeric' => 'El campo :attribute debe ser un número.',
            'min.numeric' => 'El campo :attribute debe ser mayor o igual a :min.',
            'max.string' => 'El campo :attribute no puede superar los :max caracteres',
            'max.numeric' => 'El campo :attribute no puede ser mayor a :max.',
            'max.array' => 'No podés subir más de :max fotos',
            'unique' => 'Ese :attribute ya está registrado.',
            'image' => 'El archivo debe ser una imagen.',
            'mimes' => 'La imagen debe ser jpg, jpeg, png o webp.',
            'array' => 'El campo :attribute no tiene un formato válido.',
            'foto.required' => 'Tenés que subir al menos una foto.',
            'foto.min' => 'Tenés que subir al menos una foto.',
            'foto.*.image' => 'Cada archivo debe ser una imagen.',
            'foto.*.mimes' => 'Las imágenes deben ser jpg, jpeg, png o webp.',
            'foto.*.max' => 'Cada imagen no puede superar los 2 MB.',
        ];
    }

    private function atributosValidacion(): array
    {
        return [
            'autoparte' => 'nombre de la autoparte',
            'marca' => 'marca',
            'modelo' => 'modelo',
            'anioVehiculo' => 'año',
            'codigo' => 'código',
            'estado' => 'estado',
            'precio' => 'precio',
            'color' => 'color',
            'stock' => 'stock',
            'foto' => 'foto'
        ];
    }
}
