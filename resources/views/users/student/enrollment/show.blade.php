<x-dashboard.student.base>
    <x-notification-message />
    @if ($errors->any())
        <div role="alert" class="alert alert-error">
            <span>{{ $errors->first() }}</span>
        </div>
    @endif
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="mb-6">
                <a href="{{ route('student.enrollment.index') }}" class="btn btn-ghost btn-sm gap-2">
                    <i class="fi fi-rr-arrow-left"></i>
                    Back to List
                </a>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <!-- Status Badge -->
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-xl font-semibold text-gray-800">
                            Enrollment Form Details
                        </h2>
                        <span
                            class="badge {{ strtolower($enrollment->status) === 'pending'
                                ? 'badge-warning'
                                : (strtolower($enrollment->status) === 'enrolled'
                                    ? 'badge-success'
                                    : 'badge-error') }}">
                            {{ ucfirst($enrollment->status) }}
                        </span>
                    </div>

                    <!-- Form Details -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Basic Information -->
                        <div class="space-y-4">
                            <h3 class="font-medium text-gray-700">Basic Information</h3>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <p class="text-sm text-gray-600">School Year</p>
                                    <p class="font-medium">{{ $enrollment->school_year }}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Grade Level</p>
                                    <p class="font-medium">{{ $enrollment->grade_level }}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Student Type</p>
                                    <p class="font-medium">{{ ucfirst($enrollment->type) }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Timestamps -->
                        <div class="space-y-4">
                            <h3 class="font-medium text-gray-700">Submission Details</h3>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <p class="text-sm text-gray-600">Submitted On</p>
                                    <p class="font-medium">{{ $enrollment->created_at->format('M d, Y h:i A') }}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Last Updated</p>
                                    <p class="font-medium">{{ $enrollment->updated_at->format('M d, Y h:i A') }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Attached Documents -->
                        <div class="col-span-full">
                            <h3 class="font-medium text-gray-700 mb-4">Attached Documents</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                                @forelse($enrollment->attachments as $attachment)
                                    <div class="p-4 bg-gray-50 rounded-lg border">
                                        <div class="flex items-center justify-between">
                                            <div>
                                                <p class="font-medium truncate">{{ $attachment->file_name }}</p>
                                                <p class="text-sm text-gray-500">
                                                    {{ number_format($attachment->file_size / 1024, 2) }} KB
                                                </p>
                                            </div>
                                            <a href="{{ \App\Support\PublicFile::url($attachment->file_dir) }}" target="_blank"
                                                class="btn btn-ghost btn-sm">
                                                <i class="fi fi-rr-eye"></i>
                                            </a>
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-span-full">
                                        <p class="text-gray-500 text-center">No documents attached</p>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tuition Fees Section -->
            @if ($feePlan->hasFees())
                @php
                    $full = \App\Enums\PaymentType::FULL;
                    $installment = \App\Enums\PaymentType::INSTALLMENT;
                    $covered = $totalPaid + $totalPending;
                    $balance = $feePlan->balance($covered);
                    $nextDue = $feePlan->nextDue($covered);
                    $peso = fn($amount) => '₱' . number_format($amount, 2);
                @endphp

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-4 sm:p-6">
                        <h2 class="mb-6 text-xl font-semibold text-gray-800">
                            Tuition Fees for {{ $enrollment->grade_level }}
                        </h2>

                        <!-- What the total is made of -->
                        <div class="overflow-x-auto">
                            <table class="table">
                                <thead>
                                    <tr class="bg-base-200">
                                        <th>Fee</th>
                                        <th class="text-right">Amount</th>
                                        <th class="text-right">Whole Year</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($feePlan->fees as $fee)
                                        <tr>
                                            <td class="font-medium">{{ $fee->name }}</td>
                                            <td class="text-right">{{ $fee->amount_label }}</td>
                                            <td class="text-right font-semibold">{{ $peso($fee->amount) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="text-base bg-accent/10">
                                        <td colspan="2" class="font-bold text-gray-800">Grand Total</td>
                                        <td class="text-right text-xl font-bold text-accent">{{ $peso($feePlan->total()) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <!-- Two ways to pay the same total -->
                        <h3 class="mt-8 mb-1 text-lg font-semibold text-gray-800">
                            {{ $feePlan->offersInstallment() ? 'Two Ways to Pay' : 'How to Pay' }}
                        </h3>
                        @if ($feePlan->offersInstallment())
                            <p class="mb-4 text-sm text-gray-600">Choose one. The total is the same either way.</p>
                        @endif

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="p-4 bg-green-50 rounded-lg border border-green-200">
                                <h4 class="font-semibold text-green-900 flex items-center gap-2">
                                    <i class="fi fi-rr-money-bill-wave"></i> {{ $full->label() }}
                                </h4>
                                <p class="mt-2 text-2xl font-bold text-green-700">{{ $peso($feePlan->total()) }}</p>
                                <p class="mt-1 text-sm text-green-800">Pay {{ $peso($feePlan->total()) }} at once.</p>
                                <p class="text-sm text-green-800">Includes {{ $feePlan->fees->pluck('name')->join(' + ') }}.</p>
                            </div>

                            @if ($feePlan->offersInstallment())
                                <div class="p-4 bg-blue-50 rounded-lg border border-blue-200">
                                    <h4 class="font-semibold text-blue-900 flex items-center gap-2">
                                        <i class="fi fi-rr-calendar"></i> {{ $installment->label() }}
                                    </h4>
                                    @if ($feePlan->downPayment() > 0)
                                        <p class="mt-2 text-2xl font-bold text-blue-700">
                                            {{ $peso($feePlan->downPayment()) }}
                                            <span class="text-sm font-medium">down payment</span>
                                        </p>
                                        <p class="mt-1 text-sm text-blue-800">Includes {{ $feePlan->oneTimeFees()->pluck('name')->join(' + ') }}.</p>
                                    @endif
                                    <p class="text-sm text-blue-800">
                                        {{ $feePlan->downPayment() > 0 ? 'Then' : 'Pay' }}
                                        <strong>{{ $peso($feePlan->monthlyDue()) }} / month × {{ $feePlan->months() }} months</strong>
                                        ({{ $peso($feePlan->monthlyTotal()) }}).
                                    </p>
                                    <p class="mt-1 text-sm font-semibold text-blue-900">Total: {{ $peso($feePlan->total()) }}</p>
                                </div>
                            @endif
                        </div>

                        @if ($feePlan->offersInstallment())
                            <!-- Monthly dues -->
                            <h3 class="mt-8 mb-3 text-lg font-semibold text-gray-800">Installment Schedule</h3>
                            <div class="overflow-x-auto">
                                <table class="table table-sm">
                                    <thead>
                                        <tr class="bg-base-200">
                                            <th>Payment</th>
                                            <th class="text-right">Amount</th>
                                            <th class="text-right">Balance</th>
                                            <th class="text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($feePlan->dues($totalPaid) as $due)
                                            <tr>
                                                <td class="font-medium">{{ $due['label'] }}</td>
                                                <td class="text-right">{{ $peso($due['amount']) }}</td>
                                                <td class="text-right">{{ $peso($due['balance']) }}</td>
                                                <td class="text-center">
                                                    <span class="badge badge-sm {{ ['paid' => 'badge-success', 'partial' => 'badge-warning', 'unpaid' => 'badge-ghost'][$due['status']] }}">
                                                        {{ ucfirst($due['status']) }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        <!-- Where the student stands -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-6">
                            <div class="p-4 rounded-lg bg-success/10">
                                <p class="text-xs text-gray-600">Total Paid</p>
                                <p class="text-lg font-bold text-success">{{ $peso($totalPaid) }}</p>
                            </div>
                            <div class="p-4 rounded-lg bg-warning/10">
                                <p class="text-xs text-gray-600">Waiting for Approval</p>
                                <p class="text-lg font-bold text-warning">{{ $peso($totalPending) }}</p>
                            </div>
                            <div class="p-4 rounded-lg bg-error/10">
                                <p class="text-xs text-gray-600">Remaining Balance</p>
                                <p class="text-lg font-bold text-error">{{ $peso($feePlan->balance($totalPaid)) }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment Section -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-4 sm:p-6">
                        <h2 class="mb-4 text-xl font-semibold text-gray-800">Payment Accounts</h2>

                        @if ($balance <= 0)
                            <div class="mb-4 alert alert-success">
                                <span>{{ $feePlan->isSettledBy($totalPaid)
                                    ? 'Your fees are fully paid.'
                                    : 'Your payments cover the full total. Please wait for approval.' }}</span>
                            </div>
                        @endif

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                            @foreach ($paymentAccounts as $account)
                                <div class="p-6 bg-gray-50 rounded-lg border hover:border-accent transition-colors">
                                    <div class="flex items-start justify-between mb-4">
                                        <div>
                                            <h3 class="font-medium text-gray-900">{{ $account->provider }}</h3>
                                            <p class="text-sm text-gray-600">{{ $account->account_name }}</p>
                                        </div>
                                        @if ($balance > 0)
                                            <button type="button" onclick="showPaymentModal('{{ $account->id }}')"
                                                class="btn btn-accent btn-sm" aria-label="Submit payment">
                                                <i class="fi fi-rr-plus"></i>
                                            </button>
                                        @endif
                                    </div>

                                    <div class="space-y-2">
                                        <p class="text-sm">
                                            <span class="text-gray-500">Account Number:</span>
                                            <span class="font-medium">{{ $account->account_number }}</span>
                                        </p>
                                        @if ($account->qr_image_path)
                                            <button type="button" onclick="showQRModal('{{ $account->qr_image_url }}')"
                                                class="btn btn-ghost btn-sm gap-2">
                                                <i class="fi fi-rr-qrcode"></i>
                                                View QR Code
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Payment Modal -->
                @if ($balance > 0)
                <dialog id="payment_modal" class="modal">
                    <div class="modal-box max-w-lg">
                        <h3 class="font-bold text-lg mb-4">Submit Payment</h3>
                        <form action="{{ route('student.payments.store') }}" method="POST"
                            enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="payment_account_id" id="payment_account_id">
                            <input type="hidden" name="enrollment_form_id" value="{{ $enrollment->id }}">

                            <!-- Payment Type Selection -->
                            <div class="form-control mb-4">
                                <label class="label">
                                    <span class="label-text font-semibold">Select Payment Type</span>
                                </label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <label class="cursor-pointer">
                                        <input type="radio" name="payment_type" value="{{ $full->value }}"
                                            class="peer sr-only" required
                                            data-amount="{{ $feePlan->amountDue($full, $covered) }}">
                                        <div class="p-4 h-full border-2 border-gray-200 rounded-lg peer-checked:border-success peer-checked:bg-green-50 transition-all">
                                            <div class="flex items-center gap-2 mb-2">
                                                <i class="fi fi-rr-money-bill-wave text-success"></i>
                                                <span class="font-semibold text-sm">{{ $full->label() }}</span>
                                            </div>
                                            <p class="text-xl font-bold text-success">{{ $peso($balance) }}</p>
                                            <p class="text-xs text-gray-600 mt-1">
                                                {{ $covered > 0 ? 'Pay the remaining balance at once' : 'Pay ' . $peso($balance) . ' at once' }}
                                            </p>
                                        </div>
                                    </label>

                                    @if ($feePlan->offersInstallment())
                                        <label class="cursor-pointer">
                                            <input type="radio" name="payment_type" value="{{ $installment->value }}"
                                                class="peer sr-only" required
                                                data-amount="{{ $feePlan->amountDue($installment, $covered) }}">
                                            <div class="p-4 h-full border-2 border-gray-200 rounded-lg peer-checked:border-blue-600 peer-checked:bg-blue-50 transition-all">
                                                <div class="flex items-center gap-2 mb-2">
                                                    <i class="fi fi-rr-calendar text-blue-700"></i>
                                                    <span class="font-semibold text-sm">{{ $installment->label() }}</span>
                                                </div>
                                                <p class="text-xl font-bold text-blue-700">{{ $peso($nextDue['balance']) }}</p>
                                                <p class="text-xs text-gray-600 mt-1">
                                                    {{ $nextDue['label'] }}{{ $nextDue['label'] === 'Down payment' ? ', then ' . $peso($feePlan->monthlyDue()) . ' / month × ' . $feePlan->months() . ' months' : '' }}
                                                </p>
                                            </div>
                                        </label>
                                    @endif
                                </div>
                            </div>

                            <!-- Amount (Auto-filled based on selection) -->
                            <div class="form-control mb-4">
                                <label class="label">
                                    <span class="label-text">Amount to Pay</span>
                                    <span class="label-text-alt text-accent font-semibold" id="selected_amount">
                                        Select payment type
                                    </span>
                                </label>
                                <input type="number" name="amount" id="amount_input" class="input input-bordered"
                                    required min="0" step="0.01" readonly>
                            </div>

                            <div class="form-control mb-4">
                                <label class="label">
                                    <span class="label-text">Payment Method</span>
                                </label>
                                <select name="payment_method" class="select select-bordered" required>
                                    <option value="">Select Method</option>
                                    <option value="bank_transfer">Bank Transfer</option>
                                    <option value="gcash">GCash</option>
                                    {{-- <option value="maya">Maya</option> --}}
                                    <option value="cash">Cash</option>
                                </select>
                            </div>

                            <div class="form-control mb-4">
                                <label class="label">
                                    <span class="label-text">Payment Proof</span>
                                </label>
                                <input type="file" name="attachment" class="file-input file-input-bordered w-full"
                                    accept="image/*,.pdf" required>
                                <label class="label">
                                    <span class="label-text-alt text-gray-500">Upload receipt or proof of
                                        payment</span>
                                </label>
                            </div>

                            <div class="form-control mb-6">
                                <label class="label">
                                    <span class="label-text">Note (Optional)</span>
                                </label>
                                <textarea name="note" class="textarea textarea-bordered" rows="2"
                                    placeholder="Add any additional notes about this payment"></textarea>
                            </div>

                            <div class="modal-action">
                                <button type="button" onclick="closePaymentModal()"
                                    class="btn btn-ghost">Cancel</button>
                                <button type="submit" class="btn btn-accent">Submit Payment</button>
                            </div>
                        </form>
                    </div>
                    <form method="dialog" class="modal-backdrop">
                        <button>close</button>
                    </form>
                </dialog>
                @endif
            @endif


        </div>
    </div>


    <!-- QR Code Modal -->
    <dialog id="qr_modal" class="modal">
        <div class="modal-box">
            <h3 class="font-bold text-lg mb-4">Scan QR Code</h3>
            <div class="flex justify-center">
                <img id="qr_image" src="" alt="QR Code" class="max-w-[200px]">
            </div>
            <div class="modal-action">
                <form method="dialog">
                    <button class="btn">Close</button>
                </form>
            </div>
        </div>
    </dialog>

    @push('scripts')
        <script>
            function showPaymentModal(accountId) {
                document.getElementById('payment_account_id').value = accountId;
                document.getElementById('payment_modal').showModal();
            }

            function closePaymentModal() {
                document.getElementById('payment_modal').close();
            }

            function showQRModal(qrUrl) {
                document.getElementById('qr_image').src = qrUrl;
                document.getElementById('qr_modal').showModal();
            }

            // Handle payment type selection
            document.addEventListener('DOMContentLoaded', function() {
                const paymentTypeRadios = document.querySelectorAll('input[name="payment_type"]');
                const amountInput = document.getElementById('amount_input');
                const selectedAmountLabel = document.getElementById('selected_amount');

                paymentTypeRadios.forEach(radio => {
                    radio.addEventListener('change', function() {
                        const amount = parseFloat(this.dataset.amount);
                        amountInput.value = amount.toFixed(2);
                        selectedAmountLabel.textContent = '₱' + amount.toFixed(2).replace(
                            /\d(?=(\d{3})+\.)/g, '$&,');
                    });
                });
            });
        </script>
    @endpush
</x-dashboard.student.base>
