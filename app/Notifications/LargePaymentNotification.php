<?php

namespace App\Notifications;

use App\Models\CollectionPayment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LargePaymentNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public CollectionPayment $payment,
        public float $threshold
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('تنبيه: دفعة كبيرة')
            ->greeting('مرحباً ' . $notifiable->name)
            ->line('تم تسجيل دفعة كبيرة في نظام الجباية')
            ->line('رقم السند: ' . $this->payment->receipt_no)
            ->line('المبلغ: ' . number_format($this->payment->total, 2) . ' ₪')
            ->line('الحد المعياري: ' . number_format($this->threshold, 2) . ' ₪')
            ->line('المكلف: ' . ($this->payment->mokalaf?->name ?? 'غير معروف'))
            ->action('عرض السند', url('/collection/payments/' . $this->payment->id . '/receipt'))
            ->line('يرجى مراجعة السند للتأكد من صحته');
    }

    public function toArray($notifiable): array
    {
        return [
            'payment_id' => $this->payment->id,
            'receipt_no' => $this->payment->receipt_no,
            'mokalaf_id' => $this->payment->mokalaf_id,
            'mokalaf_name' => $this->payment->mokalaf?->name,
            'total' => $this->payment->total,
            'threshold' => $this->threshold,
            'paid_at' => $this->payment->paid_at?->toDateTimeString(),
            'created_by' => $this->payment->creator?->name,
            'type' => 'large_payment',
        ];
    }
}
