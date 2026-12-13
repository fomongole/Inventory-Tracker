<?php

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Services\CategoryService;
use App\Models\Category;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

new #[Layout('layouts.app')] class extends Component {
    use WithPagination;

    // Form State
    public $name = '';
    public $description = '';
    public $parent_id = '';
    public $editingCategoryId = null;

    // Modal State
    public $showModal = false;
    public $confirmingDeletionId = null;

    protected function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'name')
                    ->where('parent_id', $this->parent_id)
                    ->ignore($this->editingCategoryId),
            ],
            'description' => [
                'nullable',
                'string',
            ],
            'parent_id' => [
                'nullable',
                'exists:categories,id',
                Rule::notIn($this->unavailableParentIds()),
            ],
        ];
    }

    // IDs that cannot be chosen as the parent while editing:
    // the category itself plus all of its descendants (picking one would create a loop).
    // Pass an already-loaded $categories collection to avoid an extra query.
    private function unavailableParentIds(?Collection $categories = null): array
    {
        if (! $this->editingCategoryId) {
            return [];
        }

        $service = app(CategoryService::class);
        $categories ??= $service->getAllWithPaths();

        return [
            $this->editingCategoryId,
            ...$service->getDescendantIdsFromMap($categories, $this->editingCategoryId),
        ];
    }

    public function openModal(): void
    {
        $this->resetValidation();
        $this->reset(['name', 'description', 'parent_id', 'editingCategoryId']);
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->resetValidation();
        $category = Category::findOrFail($id);
        $this->editingCategoryId = $id;
        $this->name = $category->name;
        $this->description = $category->description;
        $this->parent_id = $category->parent_id === null ? '' : (string) $category->parent_id;
        $this->showModal = true;
    }

    public function save(CategoryService $service): void
    {
        $this->parent_id = $this->parent_id === '' ? null : $this->parent_id;
        $this->validate($this->rules(), [
            'parent_id.not_in' => 'A category cannot be its own parent or moved under one of its sub-categories.',
        ]);

        if ($this->editingCategoryId) {
            $category = Category::findOrFail($this->editingCategoryId);
            $data = [
                'name' => $this->name,
                'description' => $this->description,
                'parent_id' => $this->parent_id,
            ];

            if ($this->categoryIsUnchanged($category, $data)) {
                return;
            }

            $service->update($category, $data);
            session()->flash('message', 'Category updated successfully.');
        } else {
            $service->create([
                'name' => $this->name,
                'description' => $this->description,
                'parent_id' => $this->parent_id,
            ]);
            session()->flash('message', 'Category created successfully.');
        }

        $this->showModal = false;
        $this->reset(['name', 'description', 'parent_id', 'editingCategoryId']);
    }

    private function categoryIsUnchanged(Category $category, array $data): bool
    {
        return $category->name === $data['name']
            && ($category->description ?? '') === ($data['description'] ?? '')
            && (string) ($category->parent_id ?? '') === (string) ($data['parent_id'] ?? '');
    }

    public function confirmDelete(int $id): void
    {
        $this->confirmingDeletionId = $id;
    }

    public function delete(CategoryService $service): void
    {
        try {
            $category = Category::findOrFail($this->confirmingDeletionId);
            $service->delete($category);
            session()->flash('message', 'Category deleted successfully.');
        } catch (ValidationException $exception) {
            session()->flash('error', $exception->validator->errors()->first('delete'));
        }

        $this->confirmingDeletionId = null;
    }

    public function render(CategoryService $service)
    {
        $categories = $service->getAllWithPaths();
        $categoryBeingDeleted = $categories->get($this->confirmingDeletionId);

        return $this->view([
            'categories' => $service->getPaginated($categories),
            'parentCategories' => $categories->except($this->unavailableParentIds($categories)),
            'categoryBeingDeleted' => $categoryBeingDeleted,
            'categoryBeingDeletedDescendantCount' => $categoryBeingDeleted
                ? count($service->getDescendantIdsFromMap($categories, $categoryBeingDeleted->getKey()))
                : 0,
        ]);
    }
};
?>

<div>
    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between sm:items-center mb-6 gap-4">
        <h2 class="text-2xl font-semibold text-gray-900">Categories</h2>
        <button wire:click="openModal" class="bg-indigo-600 text-white px-4 py-2 rounded-md hover:bg-indigo-700 text-sm font-medium w-full sm:w-auto">
            Add Category
        </button>
    </div>

    @if (session()->has('message'))
        <div class="bg-green-50 text-green-700 p-3 rounded-md mb-4 text-sm">{{ session('message') }}</div>
    @endif
    @if (session()->has('error'))
        <div class="bg-red-50 text-red-700 p-3 rounded-md mb-4 text-sm">{{ session('error') }}</div>
    @endif

    <!-- Table -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date Created</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($categories as $category)
                    <tr wire:key="category-{{ $category->id }}">
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ $category->full_path }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $category->description ?? 'N/A' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $category->created_at->format('M d, Y') }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <button wire:click="edit({{ $category->id }})" class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</button>
                            <button wire:click="confirmDelete({{ $category->id }})" class="text-red-600 hover:text-red-900">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-4 text-center text-sm text-gray-500">No categories found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-6 py-4 border-t border-gray-200">
            {{ $categories->links() }}
        </div>
    </div>

    <!-- Create/Edit Modal -->
    @if($showModal)
        <div class="fixed inset-0 bg-black/40 backdrop-blur-sm flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-lg p-6 w-full max-w-md">
                <h3 class="text-lg font-medium mb-4">{{ $editingCategoryId ? 'Edit Category' : 'Create Category' }}</h3>
                
                <form wire:submit="save" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Name <span class="text-red-500" aria-hidden="true">*</span></label>
                        <input type="text" wire:model="name" class="mt-1 block w-full rounded-md border border-gray-400 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @error('name') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Parent Category</label>
                        <x-searchable-select
                            class="mt-1"
                            model="parent_id"
                            :options="$parentCategories->map(fn ($parentCategory) => ['value' => $parentCategory->id, 'label' => $parentCategory->full_path])"
                            placeholder="None (top-level category)"
                            empty-label="None (top-level category)"
                        />
                        @error('parent_id') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Description (Optional)</label>
                        <textarea wire:model="description" rows="3" class="mt-1 block w-full rounded-md border border-gray-400 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                    </div>
                    <div class="flex justify-end space-x-3 mt-6">
                        <button type="button" wire:click="$set('showModal', false)" class="px-4 py-2 text-sm text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200">Cancel</button>
                        <button
                            type="submit"
                            @if($editingCategoryId)
                                disabled
                                x-bind:disabled="! $wire.$dirty(['name', 'description', 'parent_id'])"
                            @endif
                            class="px-4 py-2 text-sm text-white bg-indigo-600 rounded-md hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >Save</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Delete Confirmation Modal -->
    @if($confirmingDeletionId)
        <div class="fixed inset-0 bg-black/40 backdrop-blur-sm flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-lg p-6 w-full max-w-sm text-center">
                <h3 class="text-lg font-medium mb-2">Delete Category?</h3>
                <p class="text-sm text-gray-500 mb-6">
                    @if($categoryBeingDeletedDescendantCount > 0)
                        Deleting this category will also delete {{ $categoryBeingDeletedDescendantCount }} sub-categories. This action cannot be undone.
                    @else
                        Are you sure you want to delete this category? This action cannot be undone.
                    @endif
                </p>
                <div class="flex justify-center space-x-3">
                    <button wire:click="$set('confirmingDeletionId', null)" class="px-4 py-2 text-sm text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200">Cancel</button>
                    <button wire:click="delete" class="px-4 py-2 text-sm text-white bg-red-600 rounded-md hover:bg-red-700">Delete</button>
                </div>
            </div>
        </div>
    @endif
</div>