@extends('layouts.app')

@section('page-title', 'Submit purchase request')

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        <div>
            <a href="{{ route('purchase-requests.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">← Purchase requests</a>
            <h2 class="mt-3 text-2xl font-semibold tracking-tight text-[#14213d] sm:text-3xl">Submit a purchase request</h2>
            <p class="mt-2 text-sm text-slate-500">Request construction and maintenance supplies, tools, or equipment, and explain the business need.</p>
        </div>

        <div class="rounded-xl border border-indigo-100 bg-indigo-50/70 px-4 py-3 text-sm leading-6 text-indigo-900">
            The request date is recorded when you submit. The supplier is selected after Admin approval when the purchase order is created.
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('purchase-requests.store') }}" class="space-y-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            @csrf
            <div class="grid gap-5 sm:grid-cols-2">
                <div class="space-y-2 sm:col-span-2">
                    <label for="title" class="block text-sm font-semibold text-slate-700">Request title</label>
                    <input id="title" name="title" value="{{ old('title') }}" required maxlength="180" placeholder="e.g. Roofing sheets and fasteners for site repairs" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm">
                </div>
                <div class="space-y-2 sm:col-span-2">
                    <label for="purpose" class="block text-sm font-semibold text-slate-700">Business purpose</label>
                    <textarea id="purpose" name="purpose" rows="3" required maxlength="5000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('purpose') }}</textarea>
                </div>
            </div>

            <section class="space-y-4 border-t border-slate-100 pt-5">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h3 class="font-semibold text-[#14213d]">Requested items</h3>
                        <p class="mt-1 text-sm text-slate-500">Add at least one line item. Estimated unit costs are optional; the request list shows the estimated total.</p>
                    </div>
                    <button id="add-request-item" type="button" class="min-h-10 rounded-lg border border-indigo-200 px-4 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">Add item</button>
                </div>

                @php
                    $oldItems = old('items');
                    $oldItems = is_array($oldItems)
                        ? array_values(array_filter($oldItems, 'is_array'))
                        : [];
                    $oldItems = $oldItems !== [] ? $oldItems : [['quantity' => 1, 'unit' => 'unit']];
                @endphp
                <div id="request-items" data-next-item-index="{{ count($oldItems) }}" class="space-y-4">
                    @foreach ($oldItems as $itemIndex => $item)
                        <fieldset class="request-item grid gap-3 rounded-lg border border-slate-200 p-4 sm:grid-cols-2">
                            <legend class="px-1 text-sm font-semibold text-slate-700">Item {{ $itemIndex + 1 }}</legend>
                            <div class="space-y-1">
                                <label for="items-{{ $itemIndex }}-name" class="block text-xs font-medium text-slate-600">Item name</label>
                                <input id="items-{{ $itemIndex }}-name" name="items[{{ $itemIndex }}][name]" value="{{ $item['name'] ?? '' }}" required maxlength="180" class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="space-y-1">
                                    <label for="items-{{ $itemIndex }}-quantity" class="block text-xs font-medium text-slate-600">Quantity</label>
                                    <input id="items-{{ $itemIndex }}-quantity" name="items[{{ $itemIndex }}][quantity]" value="{{ $item['quantity'] ?? 1 }}" type="number" min="1" max="999999" required class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
                                </div>
                                <div class="space-y-1">
                                    <label for="items-{{ $itemIndex }}-unit" class="block text-xs font-medium text-slate-600">Unit</label>
                                    <input id="items-{{ $itemIndex }}-unit" name="items[{{ $itemIndex }}][unit]" value="{{ $item['unit'] ?? 'unit' }}" required maxlength="40" class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
                                </div>
                            </div>
                            <div class="space-y-1">
                                <label for="items-{{ $itemIndex }}-estimated_unit_price" class="block text-xs font-medium text-slate-600">Estimated unit cost</label>
                                <input id="items-{{ $itemIndex }}-estimated_unit_price" name="items[{{ $itemIndex }}][estimated_unit_price]" value="{{ $item['estimated_unit_price'] ?? '' }}" type="number" min="0" max="9999999999.99" step="0.01" class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
                            </div>
                            <div class="space-y-1">
                                <label for="items-{{ $itemIndex }}-description" class="block text-xs font-medium text-slate-600">Specifications / notes</label>
                                <input id="items-{{ $itemIndex }}-description" name="items[{{ $itemIndex }}][description]" value="{{ $item['description'] ?? '' }}" maxlength="2000" class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
                            </div>
                            @if ($itemIndex > 0)
                                <button type="button" data-remove-item class="justify-self-start text-sm font-semibold text-rose-700 hover:text-rose-900 sm:col-span-2">Remove item</button>
                            @endif
                        </fieldset>
                    @endforeach
                </div>
            </section>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('purchase-requests.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white hover:bg-indigo-700">Submit for review</button>
            </div>
        </form>

        <template id="request-item-template">
            <fieldset class="request-item grid gap-3 rounded-lg border border-slate-200 p-4 sm:grid-cols-2">
                <legend class="px-1 text-sm font-semibold text-slate-700">Item <span data-item-number></span></legend>
                <div class="space-y-1">
                    <label data-label="name" class="block text-xs font-medium text-slate-600">Item name</label>
                    <input data-name="name" required maxlength="180" class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label data-label="quantity" class="block text-xs font-medium text-slate-600">Quantity</label>
                        <input data-name="quantity" type="number" min="1" max="999999" value="1" required class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
                    </div>
                    <div class="space-y-1">
                        <label data-label="unit" class="block text-xs font-medium text-slate-600">Unit</label>
                        <input data-name="unit" value="unit" required maxlength="40" class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
                    </div>
                </div>
                <div class="space-y-1">
                    <label data-label="estimated_unit_price" class="block text-xs font-medium text-slate-600">Estimated unit cost</label>
                    <input data-name="estimated_unit_price" type="number" min="0" max="9999999999.99" step="0.01" class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
                </div>
                <div class="space-y-1">
                    <label data-label="description" class="block text-xs font-medium text-slate-600">Specifications / notes</label>
                    <input data-name="description" maxlength="2000" class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
                </div>
                <button type="button" data-remove-item class="justify-self-start text-sm font-semibold text-rose-700 hover:text-rose-900 sm:col-span-2">Remove item</button>
            </fieldset>
        </template>
    </div>

    <script>
        const requestItems = document.getElementById('request-items');
        const itemTemplate = document.getElementById('request-item-template');
        const addRequestItem = document.getElementById('add-request-item');

        addRequestItem.addEventListener('click', () => {
            const itemIndex = Number(requestItems.dataset.nextItemIndex);
            const itemCount = requestItems.querySelectorAll('.request-item').length;

            if (itemCount >= 20) {
                return;
            }

            requestItems.dataset.nextItemIndex = String(itemIndex + 1);
            const item = itemTemplate.content.cloneNode(true);
            const fieldset = item.querySelector('fieldset');

            fieldset.querySelector('[data-item-number]').textContent = String(itemIndex + 1);
            fieldset.querySelectorAll('[data-name]').forEach((input) => {
                const name = input.dataset.name;
                const fieldId = `items-${itemIndex}-${name}`;

                input.id = fieldId;
                input.name = `items[${itemIndex}][${name}]`;
                fieldset.querySelector(`[data-label="${name}"]`).htmlFor = fieldId;
            });
            requestItems.append(item);

            if (itemCount + 1 === 20) {
                addRequestItem.disabled = true;
            }
        });

        requestItems.addEventListener('click', (event) => {
            const removeButton = event.target.closest('[data-remove-item]');

            if (removeButton) {
                removeButton.closest('.request-item').remove();
                addRequestItem.disabled = false;
            }
        });
    </script>
@endsection
