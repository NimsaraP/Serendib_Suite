<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\User;
use App\Services\InvoiceWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InvoicePaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_payments_progress_from_unpaid_to_partially_paid_to_paid(): void
    {
        $invoice = Invoice::factory()->create(['total_amount' => '100.30']);
        $bookingBefore = $invoice->booking->fresh()->getAttributes();
        $this->actingAs($invoice->booking->photographer);
        foreach ([['0.00', 'Unpaid', '100.30'], ['0.10', 'Partially Paid', '100.20'], ['50.25', 'Partially Paid', '50.05'], ['100.30', 'Paid', '0.00']] as [$amount, $status, $balance]) {
            $response = $this->patch(route('photographer.invoices.payment', $invoice), ['amount_paid' => $amount]);
            $this->followRedirects($response)->assertOk()->assertSee($status)->assertSee($balance);
            $this->assertSame($status, $invoice->fresh()->payment_status);
            $this->assertSame($amount, $invoice->fresh()->amount_paid);
            $this->assertSame($balance, $invoice->fresh()->balance_due);
        }
        $this->get(route('photographer.invoices.show', $invoice))->assertOk()->assertDontSee('Save cumulative payment');
        $this->assertSame($bookingBefore, $invoice->booking->fresh()->getAttributes());
    }

    public static function invalidAmounts(): array
    {
        return [
            ['-1.00'], ['101.00'], ['10.123'], ['not-money'], ['100000000.00'], [null], [['10.00']], ['-0.00'], ['1e2'],
        ];
    }

    #[DataProvider('invalidAmounts')]
    public function test_invalid_amounts_cannot_change_an_invoice(mixed $amount): void
    {
        $invoice = Invoice::factory()->create(['total_amount' => '100.00']);
        $before = $invoice->fresh()->getAttributes();
        $this->actingAs($invoice->booking->photographer)->patchJson(route('photographer.invoices.payment', $invoice), ['amount_paid' => $amount])
            ->assertUnprocessable()->assertJsonValidationErrors('amount_paid');
        $this->assertSame($before, $invoice->fresh()->getAttributes());
    }

    public function test_decreases_and_paid_to_unpaid_transitions_are_rejected(): void
    {
        $invoice = Invoice::factory()->partiallyPaid(50)->create(['total_amount' => '100.00']);
        $this->actingAs($invoice->booking->photographer);
        foreach (['49.99', '0.00'] as $amount) {
            $this->patchJson(route('photographer.invoices.payment', $invoice), ['amount_paid' => $amount])->assertUnprocessable();
        }
        $this->patch(route('photographer.invoices.payment', $invoice), ['amount_paid' => '100.00'])->assertRedirect();
        $this->patchJson(route('photographer.invoices.payment', $invoice), ['amount_paid' => '50.00'])->assertUnprocessable();
        $this->assertSame('Paid', $invoice->fresh()->payment_status);
    }

    public static function forgedPaymentFields(): array
    {
        return array_map(fn ($field) => [$field], ['booking_id', 'client_id', 'photographer_id', 'invoice_number', 'issue_date', 'due_date', 'total_amount', 'payment_status', 'notes']);
    }

    #[DataProvider('forgedPaymentFields')]
    public function test_payment_requests_cannot_change_other_invoice_fields(string $field): void
    {
        $invoice = Invoice::factory()->create();
        $this->actingAs($invoice->booking->photographer)->patchJson(route('photographer.invoices.payment', $invoice), ['amount_paid' => '1.00', $field => 'forged'])
            ->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertSame('0.00', $invoice->fresh()->amount_paid);
    }

    public function test_only_the_assigned_photographer_can_record_payments(): void
    {
        $invoice = Invoice::factory()->create();
        $url = route('photographer.invoices.payment', $invoice);
        $this->patch($url, ['amount_paid' => '1.00'])->assertRedirect(route('login'));
        foreach ([$invoice->client, User::factory()->create(), User::factory()->photographer()->create(), User::factory()->create(['role' => 'admin'])] as $user) {
            $this->actingAs($user)->patch($url, ['amount_paid' => '1.00'])->assertForbidden();
        }
        $this->assertSame('0.00', $invoice->fresh()->amount_paid);
    }

    public function test_zero_total_invoices_are_paid_and_cannot_receive_money(): void
    {
        $invoice = Invoice::factory()->create(['total_amount' => '0.00']);
        $this->assertSame('Paid', $invoice->payment_status);
        $this->actingAs($invoice->booking->photographer);
        $this->patch(route('photographer.invoices.payment', $invoice), ['amount_paid' => '0.00'])->assertRedirect();
        $this->patchJson(route('photographer.invoices.payment', $invoice), ['amount_paid' => '0.01'])->assertUnprocessable();
        $this->assertSame('0.00', $invoice->fresh()->balance_due);
    }

    public function test_equal_cumulative_amounts_are_idempotent_retries(): void
    {
        $invoice = Invoice::factory()->partiallyPaid(20)->create(['total_amount' => '100.00']);
        $this->actingAs($invoice->booking->photographer);
        foreach (range(1, 2) as $attempt) {
            $this->patch(route('photographer.invoices.payment', $invoice), ['amount_paid' => '20.00'])->assertRedirect();
        }
        $this->assertSame('20.00', $invoice->fresh()->amount_paid);
        $this->assertSame('Partially Paid', $invoice->fresh()->payment_status);
    }

    public function test_stale_competing_payment_cannot_overwrite_a_higher_stored_amount(): void
    {
        $invoice = Invoice::factory()->create(['total_amount' => '100.00']);
        $stale = Invoice::findOrFail($invoice->id);
        $owner = $invoice->booking->photographer;
        $workflow = app(InvoiceWorkflow::class);
        $workflow->recordPayment($owner, $invoice, '75.00');
        try {
            $workflow->recordPayment($owner, $stale, '50.00');
            $this->fail('A stale lower cumulative amount must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('amount_paid', $exception->errors());
        }
        $this->assertSame('75.00', $invoice->fresh()->amount_paid);
    }

    public function test_payment_validation_errors_are_displayed(): void
    {
        $invoice = Invoice::factory()->create(['total_amount' => '100.00']);
        $this->actingAs($invoice->booking->photographer);
        $response = $this->from(route('photographer.invoices.show', $invoice))->patch(route('photographer.invoices.payment', $invoice), ['amount_paid' => '101.00']);
        $this->followRedirects($response)->assertOk()->assertSee('Please correct the following:');
    }
}
