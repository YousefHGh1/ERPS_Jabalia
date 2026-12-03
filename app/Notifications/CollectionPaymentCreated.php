<?php

namespace App\Notifications;

use App\Models\CollectionPayment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CollectionPaymentCreated extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public CollectionPayment $payment
    ) {}

    /**
     * Get the notification's delivery channels.
     */
    public function via($notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('سند قبض جديد')
            ->greeting('مرحباً ' . $notifiable->name)
            ->line('تم إنشاء سند قبض جديد في نظام الجباية')
            ->line('رقم السند: ' . $this->payment->receipt_no)
            ->line('المبلغ: ' . number_format($this->payment->total, 2) . ' ₪')
            ->line('الحالة: ' . ($this->payment->status === 'pending_approval' ? 'معلق للموافقة' : 'معتمد'))
            ->action('عرض السند', url('/collection/payments/' . $this->payment->id . '/receipt'))
            ->line('شكراً لاستخدامك نظام الجباية');
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray($notifiable): array
    {
        return [
            'payment_id' => $this->payment->id,
            'receipt_no' => $this->payment->receipt_no,
            'mokalaf_id' => $this->payment->mokalaf_id,
            'mokalaf_name' => $this->payment->mokalaf?->name,
            'total' => $this->payment->total,
            'discount_total' => $this->payment->discount_total,
            'status' => $this->payment->status,
            'paid_at' => $this->payment->paid_at?->toDateTimeString(),
            'method' => $this->payment->method,
            'created_by' => $this->payment->creator?->name,
            'type' => 'collection_payment_created',
        ];
    }
}
