@extends('layouts.plain')
@section('title', 'Products Management')

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<style>
    .image-preview-container {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
        gap: 12px;
        margin-top: 12px;
    }
    .image-preview {
        position: relative;
        width: 100%;
        aspect-ratio: 1;
        border-radius: 8px;
        overflow: hidden;
        border: 2px solid #e5e7eb;
        background: #f3f4f6;
    }
    .image-preview img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .image-preview .remove-btn {
        position: absolute;
        top: 4px;
        right: 4px;
        background: #dc2626;
        color: white;
        border: none;
        border-radius: 50%;
        width: 24px;
        height: 24px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        line-height: 1;
    }
    .image-preview .remove-btn:hover {
        background: #b91c1c;
    }
    .badge-featured {
        position: absolute;
        bottom: 4px;
        left: 4px;
        background: #2563eb;
        color: white;
        font-size: 11px;
        padding: 2px 8px;
        border-radius: 4px;
    }
</style>
@endpush

@section('content')
<div class="min-h-screen bg-gray-50 p-6">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900 mb-2">Products Management</h1>
        <p class="text-gray-600">Manage laboratory equipment and reagents</p>
    </div>

    <!-- Toolbar -->
    <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
        <div class="flex flex-col md:flex-row gap-4 justify-between items-start md:items-center">
            <div class="flex flex-wrap gap-2">
                <button class="filter-btn px-4 py-2 rounded-lg border border-gray-300 text-gray-600 hover:border-blue-500 hover:text-blue-500 transition-colors active" data-category="all">
                    All
                </button>
                <button class="filter-btn px-4 py-2 rounded-lg border border-gray-300 text-gray-600 hover:border-blue-500 hover:text-blue-500 transition-colors" data-category="hematology">
                    Hematology
                </button>
                <button class="filter-btn px-4 py-2 rounded-lg border border-gray-300 text-gray-600 hover:border-blue-500 hover:text-blue-500 transition-colors" data-category="chemistry">
                    Chemistry
                </button>
                <button class="filter-btn px-4 py-2 rounded-lg border border-gray-300 text-gray-600 hover:border-blue-500 hover:text-blue-500 transition-colors" data-category="immunology">
                    Immunology
                </button>
                <button class="filter-btn px-4 py-2 rounded-lg border border-gray-300 text-gray-600 hover:border-blue-500 hover:text-blue-500 transition-colors" data-category="coagulation">
                    Coagulation
                </button>
                <button class="filter-btn px-4 py-2 rounded-lg border border-gray-300 text-gray-600 hover:border-blue-500 hover:text-blue-500 transition-colors" data-category="microscopy">
                    Microscopy
                </button>
                <button class="filter-btn px-4 py-2 rounded-lg border border-gray-300 text-gray-600 hover:border-blue-500 hover:text-blue-500 transition-colors" data-category="molecular">
                    Molecular
                </button>
            </div>

            <div class="flex gap-3 w-full md:w-auto">
                <div class="relative flex-1 md:w-64">
                    <input type="text" id="searchInput" placeholder="Search..." class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <svg class="w-5 h-5 text-gray-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </div>
                <button id="addBtn" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors font-medium">
                    + Add Product
                </button>
            </div>
        </div>
    </div>

    <!-- Products Grid -->
    <div id="productsGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($products as $product)
        <div class="product-card bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden hover:shadow-md transition-shadow" data-category="{{ $product->category }}">
            <div class="p-5">
                <!-- Header -->
                <div class="flex items-start justify-between mb-3">
                    <span class="px-3 py-1 text-xs font-semibold rounded-full" style="background-color: {{ $product->getCategoryColor() }}20; color: {{ $product->getCategoryColor() }};">
                        {{ strtoupper($product->category) }}
                    </span>
                    <div class="flex gap-2">
                        <button class="edit-btn p-1.5 text-gray-400 hover:text-blue-600 transition-colors" data-id="{{ $product->id }}" title="Edit">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                            </svg>
                        </button>
                        <button class="delete-btn p-1.5 text-gray-400 hover:text-red-600 transition-colors" data-id="{{ $product->id }}" title="Delete">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Image -->
                @if($product->images && count($product->images) > 0)
                <div class="mb-4 rounded-lg overflow-hidden bg-gray-100 h-40">
                    <img src="{{ Storage::url($product->images[0]) }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                </div>
                @else
                <div class="mb-4 rounded-lg bg-gray-100 h-40 flex items-center justify-center">
                    <svg class="w-12 h-12 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                </div>
                @endif

                <!-- Content -->
                <h3 class="font-semibold text-gray-900 text-base mb-1 line-clamp-2">{{ $product->name }}</h3>
                <p class="text-sm text-gray-600 mb-3 line-clamp-2">{{ $product->overview ?? 'No description' }}</p>

                <!-- Footer -->
                <div class="pt-3 border-t border-gray-100 text-xs text-gray-500 flex gap-3">
                    @if($product->features && count($product->features) > 0)
                    <span>{{ count($product->features) }} Features</span>
                    @endif
                    @if($product->reagent_lists && count($product->reagent_lists) > 0)
                    <span>{{ count($product->reagent_lists) }} Reagents</span>
                    @endif
                </div>
            </div>
        </div>
        @empty
        <div class="col-span-full text-center py-16">
            <svg class="w-16 h-16 text-gray-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
            </svg>
            <h3 class="text-lg font-medium text-gray-900 mb-1">No products found</h3>
            <p class="text-gray-500 mb-4">Start by adding your first product</p>
            <button id="addEmptyBtn" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                Add Product
            </button>
        </div>
        @endforelse
    </div>

    <!-- Pagination -->
    @if($products->hasPages())
    <div class="mt-8 flex justify-center">
        {{ $products->links() }}
    </div>
    @endif
</div>

<!-- Modal -->
<div id="modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50 hidden">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-2xl max-h-[90vh] overflow-hidden flex flex-col">
        <!-- Header -->
        <div class="px-6 py-4 border-b border-gray-200 bg-blue-600">
            <div class="flex items-center justify-between">
                <h2 id="modalTitle" class="text-xl font-semibold text-white">Add Product</h2>
                <button id="closeBtn" class="p-1 text-white hover:bg-blue-700 rounded-lg transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Body -->
        <div class="overflow-y-auto flex-1 p-6">
            <form id="form" enctype="multipart/form-data" class="space-y-6">
                @csrf
                <input type="hidden" id="productId">
                <input type="hidden" id="method" value="POST">

                <!-- Row 1: Name & Category -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Product Name *</label>
                        <input type="text" name="name" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Enter product name">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Category *</label>
                        <select name="category" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Select category</option>
                            <option value="hematology">Hematology</option>
                            <option value="chemistry">Chemistry</option>
                            <option value="immunology">Immunology/Serology</option>
                            <option value="coagulation">Coagulation</option>
                            <option value="microscopy">Microscopy</option>
                            <option value="molecular">Molecular</option>
                        </select>
                    </div>
                </div>

                <!-- Overview -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Overview</label>
                    <textarea name="overview" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Brief product overview"></textarea>
                </div>
                <!-- Specifications -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Specifications (one per line)</label>
                    <textarea name="specifications" rows="4" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Specification 1&#10;Specification 2&#10;Specification 3"></textarea>
                </div>

                <!-- Images -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Images</label>
                    <input type="file" name="images[]" multiple accept="image/*" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <p class="text-xs text-gray-500 mt-1">First image will be featured. Max 2MB per image.</p>
                    <div id="previewContainer" class="image-preview-container"></div>
                </div>

                <!-- Features & Applications -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Features (one per line)</label>
                        <textarea name="features" rows="4" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Feature 1&#10;Feature 2&#10;Feature 3"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Applications (one per line)</label>
                        <textarea name="applications" rows="4" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Application 1&#10;Application 2"></textarea>
                    </div>
                </div>

                <!-- Technical Specs & Certifications -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Technical Specs</label>
                        <textarea name="technical_specs" rows="4" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Spec: Value"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Certifications</label>
                        <textarea name="certifications" rows="4" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="ISO 13485&#10;CE Certified"></textarea>
                    </div>
                </div>

                <!-- Reagent Lists -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Reagent Lists (one per line)</label>
                    <textarea name="reagent_lists" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Reagent 1&#10;Reagent 2"></textarea>
                </div>

                <!-- Brochure -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Brochure PDF</label>
                    <input type="file" name="brochure" accept="application/pdf" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <p class="text-xs text-gray-500 mt-1">Max 5MB</p>
                </div>
            </form>
        </div>

        <!-- Footer -->
        <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex justify-between">
            <p class="text-sm text-gray-500">* Required fields</p>
            <div class="flex gap-3">
                <button type="button" id="cancelBtn" class="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors font-medium">
                    Cancel
                </button>
                <button type="button" id="saveBtn" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors font-medium">
                    Save Product
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('modal');
    const form = document.getElementById('form');
    const addBtn = document.getElementById('addBtn');
    const addEmptyBtn = document.getElementById('addEmptyBtn');
    const closeBtn = document.getElementById('closeBtn');
    const cancelBtn = document.getElementById('cancelBtn');
    const saveBtn = document.getElementById('saveBtn');
    const previewContainer = document.getElementById('previewContainer');
    const imageInput = form.querySelector('input[name="images[]"]');

    let currentCategory = 'all';
    let currentSearch = '';

    // Category Filter
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active', 'border-blue-500', 'text-blue-500', 'bg-blue-50'));
            this.classList.add('active', 'border-blue-500', 'text-blue-500', 'bg-blue-50');
            currentCategory = this.dataset.category;
            filterProducts();
        });
    });

    // Search
    document.getElementById('searchInput').addEventListener('input', function(e) {
        currentSearch = e.target.value.toLowerCase();
        filterProducts();
    });

    function filterProducts() {
        let visible = 0;
        document.querySelectorAll('.product-card').forEach(card => {
            const cat = card.dataset.category;
            const text = card.textContent.toLowerCase();
            const show = (currentCategory === 'all' || cat === currentCategory) && 
                        (currentSearch === '' || text.includes(currentSearch));
            card.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        if (visible === 0) {
            let empty = document.querySelector('.col-span-full');
            if (!empty) {
                empty = document.createElement('div');
                empty.className = 'col-span-full text-center py-16';
                empty.innerHTML = `
                    <svg class="w-16 h-16 text-gray-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    <h3 class="text-lg font-medium text-gray-900 mb-1">No results found</h3>
                    <p class="text-gray-500">Try adjusting your filters</p>
                `;
                document.getElementById('productsGrid').appendChild(empty);
            }
        }
    }

    // Image Preview
    imageInput.addEventListener('change', function() {
        previewContainer.innerHTML = '';
        Array.from(this.files).forEach((file, i) => {
            const reader = new FileReader();
            reader.onload = e => {
                const div = document.createElement('div');
                div.className = 'image-preview';
                div.innerHTML = `
                    <img src="${e.target.result}">
                    <button type="button" class="remove-btn" data-index="${i}">×</button>
                    ${i === 0 ? '<span class="badge-featured">Featured</span>' : ''}
                `;
                previewContainer.appendChild(div);
            };
            reader.readAsDataURL(file);
        });
    });

    previewContainer.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-btn')) {
            e.preventDefault();
            const idx = parseInt(e.target.dataset.index);
            const dt = new DataTransfer();
            Array.from(imageInput.files).forEach((f, i) => {
                if (i !== idx) dt.items.add(f);
            });
            imageInput.files = dt.files;
            imageInput.dispatchEvent(new Event('change'));
        }
    });

    // Modal Controls
    [addBtn, addEmptyBtn].forEach(b => {
        b?.addEventListener('click', () => openModal());
    });

    [closeBtn, cancelBtn].forEach(b => {
        b.addEventListener('click', () => closeModal());
    });

    modal.addEventListener('click', e => {
        if (e.target === modal) closeModal();
    });

    function openModal(productId = null) {
        form.reset();
        previewContainer.innerHTML = '';
        document.getElementById('productId').value = '';
        document.getElementById('method').value = 'POST';
        document.getElementById('modalTitle').textContent = 'Add Product';

        if (productId) {
            Swal.fire({ title: 'Loading...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            fetch(`/products/${productId}`)
                .then(r => r.json())
                .then(data => {
                    Swal.close();
                    if (!data.success) throw new Error('Failed to load');
                    const p = data.product;
                    document.getElementById('productId').value = p.id;
                    document.getElementById('method').value = 'PUT';
                    document.getElementById('modalTitle').textContent = 'Edit Product';
                    form.name.value = p.name;
                    form.category.value = p.category;
                    form.overview.value = p.overview || '';
                    form.specifications.value = Array.isArray(p.specifications) ? p.specifications.join('\n') : '';
                    form.features.value = Array.isArray(p.features) ? p.features.join('\n') : '';
                    form.applications.value = Array.isArray(p.applications) ? p.applications.join('\n') : '';
                    form.technical_specs.value = Array.isArray(p.technical_specs) ? p.technical_specs.join('\n') : '';
                    form.certifications.value = Array.isArray(p.certifications) ? p.certifications.join('\n') : '';
                    form.reagent_lists.value = Array.isArray(p.reagent_lists) ? p.reagent_lists.join('\n') : '';
                })
                .catch(e => {
                    Swal.fire({ icon: 'error', title: 'Error', text: e.message });
                });
        }
        modal.classList.remove('hidden');
    }

    function closeModal() {
        modal.classList.add('hidden');
    }

    // Edit
    document.addEventListener('click', e => {
        if (e.target.closest('.edit-btn')) {
            openModal(e.target.closest('.edit-btn').dataset.id);
        }
    });

    // Delete
    document.addEventListener('click', e => {
        const btn = e.target.closest('.delete-btn');
        if (!btn) return;

        const id = btn.dataset.id;

        Swal.fire({
            title: 'Are you sure?',
            text: "This product will be permanently deleted.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Delete'
        }).then(result => {
            if (result.isConfirmed) {
                fetch(`/products/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value,
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire('Deleted!', 'Product has been removed.', 'success')
                            .then(() => location.reload());
                    } else {
                        Swal.fire('Error', data.message || 'Failed to delete product', 'error');
                    }
                })
                .catch(() => {
                    Swal.fire('Error', 'Server error occurred.', 'error');
                });
            }
        });
    });

    // Save
    saveBtn.addEventListener('click', () => {
        const fd = new FormData(form);
        const id = document.getElementById('productId').value;
        const url = id ? `/products/${id}` : '/products';
        
        if (id) fd.append('_method', 'PUT');

        Swal.fire({ title: 'Saving...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
        
        fetch(url, {
            method: 'POST',
            body: fd,
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            }
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                Swal.fire({ icon: 'success', title: data.message, timer: 1500 }).then(() => location.reload());
            } else throw new Error(data.errors ? Object.values(data.errors).flat().join(', ') : data.message);
        })
        .catch(e => Swal.fire({ icon: 'error', title: 'Error', text: e.message }));
    });
});
</script>
@endpush