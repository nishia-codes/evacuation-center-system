<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DisasterEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EventRecordController extends Controller
{
    /**
     * Get the authenticated Admin's barangay ID.
     */
    private function barangayId(): int
    {
        $user = Auth::user();

        abort_unless(
            $user && $user->role === 'admin',
            403,
            'Unauthorized access.'
        );

        abort_unless(
            $user->barangay_id,
            403,
            'Your account is not assigned to a barangay.'
        );

        return (int) $user->barangay_id;
    }

    /**
     * Find an event belonging to the authenticated Admin's barangay.
     */
    private function findEvent(int $eventId): DisasterEvent
    {
        return DisasterEvent::where('barangay_id', $this->barangayId())
            ->findOrFail($eventId);
    }

    /*
    |--------------------------------------------------------------------------
    | AFFECTED AREAS
    |--------------------------------------------------------------------------
    */

    public function storeArea(Request $request, int $eventId): RedirectResponse
    {
        $event = $this->findEvent($eventId);

        $validated = $request->validate([
            'area_name' => ['required', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $event->affectedAreas()->create([
            'area_name' => $validated['area_name'],
            'status' => $validated['status'] ?? 'Affected',
            'location' => $validated['location'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('admin.disaster-management.events.show', ['id' => $event->id, 'tab' => 'affected-areas'])
            ->with('success', 'Affected area added successfully.');
    }

    public function updateArea(Request $request, int $eventId, int $areaId): RedirectResponse
    {
        $event = $this->findEvent($eventId);
        $area = $event->affectedAreas()->findOrFail($areaId);

        $validated = $request->validate([
            'area_name' => ['required', 'string', 'max:255'],
            'status' => ['required', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $area->update($validated);

        return redirect()
            ->route('admin.disaster-management.events.show', ['id' => $event->id, 'tab' => 'affected-areas'])
            ->with('success', 'Affected area updated successfully.');
    }

    public function destroyArea(int $eventId, int $areaId): RedirectResponse
    {
        $event = $this->findEvent($eventId);
        $area = $event->affectedAreas()->findOrFail($areaId);
        $area->delete();

        return redirect()
            ->route('admin.disaster-management.events.show', ['id' => $event->id, 'tab' => 'affected-areas'])
            ->with('success', 'Affected area deleted successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | INSTRUCTIONS
    |--------------------------------------------------------------------------
    */

    public function storeInstruction(Request $request, int $eventId): RedirectResponse
    {
        $event = $this->findEvent($eventId);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'priority' => ['nullable', 'string', 'max:100'],
            'details' => ['required', 'string'],
        ]);

        $event->instructions()->create([
            'title' => $validated['title'],
            'priority' => $validated['priority'] ?? 'Normal',
            'details' => $validated['details'],
        ]);

        return redirect()
            ->route('admin.disaster-management.events.show', ['id' => $event->id, 'tab' => 'instructions'])
            ->with('success', 'Instruction added successfully.');
    }

    public function updateInstruction(
        Request $request,
        int $eventId,
        int $instructionId
    ): RedirectResponse {
        $event = $this->findEvent($eventId);
        $instruction = $event->instructions()->findOrFail($instructionId);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'priority' => ['required', 'string', 'max:100'],
            'details' => ['required', 'string'],
        ]);

        $instruction->update($validated);

        return redirect()
            ->route('admin.disaster-management.events.show', ['id' => $event->id, 'tab' => 'instructions'])
            ->with('success', 'Instruction updated successfully.');
    }

    public function destroyInstruction(int $eventId, int $instructionId): RedirectResponse
    {
        $event = $this->findEvent($eventId);
        $instruction = $event->instructions()->findOrFail($instructionId);
        $instruction->delete();

        return redirect()
            ->route('admin.disaster-management.events.show', ['id' => $event->id, 'tab' => 'instructions'])
            ->with('success', 'Instruction deleted successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | ANNOUNCEMENTS
    |--------------------------------------------------------------------------
    */

    public function storeAnnouncement(Request $request, int $eventId): RedirectResponse
    {
        $event = $this->findEvent($eventId);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'priority' => ['nullable', 'string', 'max:100'],
            'target_scope' => ['required', 'string', 'max:255'],
            'details' => ['required', 'string'],
            'published_at' => ['nullable', 'date'],
        ]);

        $event->announcements()->create([
            'title' => $validated['title'],
            'priority' => $validated['priority'] ?? 'Normal',
            'target_scope' => $validated['target_scope'],
            'details' => $validated['details'],
            'published_at' => $validated['published_at'] ?? now(),
        ]);

        return redirect()
            ->route('admin.disaster-management.events.show', ['id' => $event->id, 'tab' => 'announcements'])
            ->with('success', 'Announcement added successfully.');
    }

    public function updateAnnouncement(
        Request $request,
        int $eventId,
        int $announcementId
    ): RedirectResponse {
        $event = $this->findEvent($eventId);
        $announcement = $event->announcements()->findOrFail($announcementId);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'priority' => ['required', 'string', 'max:100'],
            'target_scope' => ['required', 'string', 'max:255'],
            'details' => ['required', 'string'],
            'published_at' => ['nullable', 'date'],
        ]);

        $announcement->update($validated);

        return redirect()
            ->route('admin.disaster-management.events.show', ['id' => $event->id, 'tab' => 'announcements'])
            ->with('success', 'Announcement updated successfully.');
    }

    public function destroyAnnouncement(int $eventId, int $announcementId): RedirectResponse
    {
        $event = $this->findEvent($eventId);
        $announcement = $event->announcements()->findOrFail($announcementId);
        $announcement->delete();

        return redirect()
            ->route('admin.disaster-management.events.show', ['id' => $event->id, 'tab' => 'announcements'])
            ->with('success', 'Announcement deleted successfully.');
    }
}