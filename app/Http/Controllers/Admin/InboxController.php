<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportStatus;
use App\Http\Controllers\Admin\Concerns\LogsAdminActions;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\GameReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Báo lỗi game từ người chơi & tin nhắn liên hệ */
class InboxController extends Controller
{
    use LogsAdminActions;

    public function reports(Request $request): View
    {
        $status = $request->query('status', 'open');

        return view('admin.inbox.reports', [
            'status' => $status,
            'reports' => GameReport::with(['game', 'user:id,name,username', 'version'])
                ->when(in_array($status, ReportStatus::values(), true), fn ($q) => $q->where('status', $status))
                ->latest('id')->paginate(30)->withQueryString(),
        ]);
    }

    public function updateReport(Request $request, GameReport $report): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(ReportStatus::class)]]);
        $report->forceFill([
            'status' => $data['status'],
            'resolved_by' => $data['status'] === 'open' ? null : $request->user()->id,
            'resolved_at' => $data['status'] === 'open' ? null : now(),
        ])->save();
        $this->logAction($request, 'report.'.$data['status'], $report);

        return back()->with('success', 'Đã cập nhật báo lỗi.');
    }

    public function messages(): View
    {
        return view('admin.inbox.messages', ['messages' => ContactMessage::latest('id')->paginate(30)]);
    }

    public function readMessage(ContactMessage $message): RedirectResponse
    {
        $message->forceFill(['read_at' => $message->read_at ? null : now()])->save();

        return back();
    }
}
