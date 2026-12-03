<?php

namespace App\Notifications;

use App\Models\CollectionPayment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CollectionPaymentCancelled extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public CollectionPayment $payment,
        public string $reason
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('إلغاء سند قبض')
            ->greeting('مرحباً ' . $notifiable->name)
            ->line('تم إلغاء سند قبض في نظام الجباية')
            ->line('رقم السند: ' . $this->payment->receipt_no)
            ->line('سبب الإلغاء: ' . $this->reason)
            ->line('المبلغ: ' . number_format($this->payment->total, 2) . ' ₪')
            ->action('عرض السند', url('/collection/payments/' . $this->payment->id . '/receipt'));
    }

    public function toArray($notifiable): array
    {
        return [
            'payment_id' => $this->payment->id,
            'receipt_no' => $this->payment->receipt_no,
            'mokalaf_id' => $this->payment->mokalaf_id,
            'mokalaf_name' => $this->payment->mokalaf?->name,
            'total' => $this->payment->total,
            'reason' => $this->reason,
            'cancelled_by' => $this->payment->cancelled_by,
            'cancelled_at' => $this->payment->cancelled_at?->toDateTimeString(),
            'type' => 'collection_payment_cancelled',
        ];
    }
}
