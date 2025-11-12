<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\User;
use App\Models\Order;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class AdminController extends Controller
{
    // Dashboard con estadísticas generales
    public function dashboard()
    {
        try {
            $stats = [
                'total_books' => Book::count(),
                'total_users' => User::where('is_admin', false)->count(),
                'total_orders' => Order::count(),
                'recent_books' => Book::latest()->take(5)->get(),
            ];

            return view('admin.dashboard', compact('stats'));
        } catch (\Exception $e) {
            return back()->with('error', 'Error al cargar el dashboard: ' . $e->getMessage());
        }
    }

    // Obtener todos los libros (Vista)
    public function getBooks()
    {
        try {
            $books = Book::with('category')->paginate(10);
            return view('admin.books.index', compact('books'));
        } catch (\Exception $e) {
            return back()->with('error', 'Error al obtener libros: ' . $e->getMessage());
        }
    }

    // Formulario para crear nuevo libro
    public function createBookForm()
    {
        $categories = Category::all();
        return view('admin.books.create', compact('categories'));
    }

    // Crear nuevo libro
    public function createBook(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'isbn' => 'required|string|max:20',
            'gonvill_code' => 'nullable|string|max:255',
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'publisher' => 'nullable|string|max:255',
            'publication_year' => 'nullable|integer|min:1900|max:' . (date('Y') + 1),
            'edition' => 'nullable|string|max:50',
            'language' => 'nullable|string|max:50',
            'price' => 'required|numeric|min:0',
            'pages' => 'nullable|integer|min:1',
            'description' => 'nullable|string',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'category_id' => 'required|exists:categories,category_id', // ✅ CORREGIDO
            'status' => 'required|in:available,unavailable,discontinued',
            'type' => 'nullable|string|max:50',
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $data = $request->except('cover_image');
            
            // Manejar la imagen si existe
            if ($request->hasFile('cover_image')) {
                $imageName = time() . '_' . $request->file('cover_image')->getClientOriginalName();
                $request->file('cover_image')->move(public_path('img'), $imageName);
                $data['cover_image'] = $imageName;
            }

            $book = Book::create($data);

            return redirect()
                ->route('admin.books.index')
                ->with('success', 'Libro creado exitosamente');
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Error al crear libro: ' . $e->getMessage())
                ->withInput();
        }
    }

    // Formulario para editar libro
    public function editBookForm($id)
    {
        try {
            $book = Book::findOrFail($id);
            $categories = Category::all();
            return view('admin.books.edit', compact('book', 'categories'));
        } catch (\Exception $e) {
            return redirect()
                ->route('admin.books.index')
                ->with('error', 'Libro no encontrado');
        }
    }

    // Actualizar libro
    public function updateBook(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'isbn' => 'required|string|max:20',
            'gonvill_code' => 'nullable|string|max:255',
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'publisher' => 'nullable|string|max:255',
            'publication_year' => 'nullable|integer|min:1900|max:' . (date('Y') + 1),
            'edition' => 'nullable|string|max:50',
            'language' => 'nullable|string|max:50',
            'price' => 'required|numeric|min:0',
            'pages' => 'nullable|integer|min:1',
            'description' => 'nullable|string',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'category_id' => 'required|exists:categories,category_id', // ✅ CORREGIDO
            'status' => 'required|in:available,unavailable,discontinued',
            'type' => 'nullable|string|max:50',
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $book = Book::findOrFail($id);
            $data = $request->except('cover_image');

            // Manejar la nueva imagen si existe
            if ($request->hasFile('cover_image')) {
                // Eliminar imagen anterior si existe
                if ($book->cover_image && file_exists(public_path('img/' . $book->cover_image))) {
                    unlink(public_path('img/' . $book->cover_image));
                }
                
                $imageName = time() . '_' . $request->file('cover_image')->getClientOriginalName();
                $request->file('cover_image')->move(public_path('img'), $imageName);
                $data['cover_image'] = $imageName;
            }

            $book->update($data);

            return redirect()
                ->route('admin.books.index')
                ->with('success', 'Libro actualizado exitosamente');
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Error al actualizar libro: ' . $e->getMessage())
                ->withInput();
        }
    }

    // Eliminar libro
    public function deleteBook($id)
    {
        try {
            $book = Book::findOrFail($id);
            
            // Eliminar imagen si existe
            if ($book->cover_image && file_exists(public_path('img/' . $book->cover_image))) {
                unlink(public_path('img/' . $book->cover_image));
            }
            
            $book->delete();

            return redirect()
                ->route('admin.books.index')
                ->with('success', 'Libro eliminado exitosamente');
        } catch (\Exception $e) {
            return back()->with('error', 'Error al eliminar libro: ' . $e->getMessage());
        }
    }
}