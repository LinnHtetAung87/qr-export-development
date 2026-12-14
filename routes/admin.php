<?php

use App\Models\User;
use App\Models\Product;
use Barryvdh\DomPDF\Facade\PDF;

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\SubCategoryController;
use App\Http\Controllers\ActivityLogController;






Route::prefix('admin')->name('admin.')->middleware(['auth', 'verified'])->group(function () {
    // Route::get('pdf',function(){
    // $data=[
    // 'product'=>Product::all()
    // ];
    // $pdf=PDF::loadView('admin.products.product-pdf',$data);
    // return $pdf->download('product-pdf.pdf');
    // });
    Route::get('/dashboard',[ProfileController::class,'dashboard'])->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/remove_profile_photo/{user_id}', [ProfileController::class, 'removeProfilePhoto'])->name('remove_profile_photo');

    // Catalogue management: admin or editor role only. Self-registered
    // accounts have no role (or the plain 'user' role) and get 403 here.
    Route::middleware('role:admin|editor')->group(function () {
        Route::get('product_pdf/{uuid}',[ProductController::class,'product_pdf'])->name('product_pdf');
        Route::get('/generate_pdf/{uuid}',[ProductController::class,'generatePDF'])->name('generate_pdf');
        Route::resource('product',ProductController::class);
        Route::resource('category',CategoryController::class);
        Route::resource('subcategory',SubCategoryController::class);
        Route::resource('collection',CollectionController::class);
        Route::get('/products-export-csv',[ProductController::class,'exportCsv'])->name('product.export');
        Route::post('/products-import-csv',[ProductController::class,'importCsv'])->name('product.import');
        Route::post('/products-labels',[ProductController::class,'labels'])->name('product.labels');
        Route::get('/remove-external-img/{id}',[ProductController::class,'removeImage'])->name('remove.image');
        // DB-stored product images (base64 in product_images.image_data);
        // falls back to the legacy public-disk file for old rows.
        Route::get('/product-images/{id}',[ProductController::class,'showImage'])->name('product-image.show');
    });

    // User/role/permission administration and activity log: admin only
    // (controllers additionally enforce their spatie permissions).
    Route::middleware('role:admin')->group(function () {
        Route::resource('user',UserController::class);
        Route::resource('role',RoleController::class);
        Route::resource('permission',PermissionController::class);
        Route::get('/activity-log',[ActivityLogController::class,'index'])->name('activity.index');
    });
    Route::get('/locale/{locale}', function ($locale) {
        if (in_array($locale, ['en', 'my'])) {
            session(['locale' => $locale]);
        }
        return back();
    })->name('locale');




});