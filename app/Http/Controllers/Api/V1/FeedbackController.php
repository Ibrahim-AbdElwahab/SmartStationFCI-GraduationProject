<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use App\Models\FeedbackResponse;
use App\Models\Station;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FeedbackController extends Controller
{
    /**
     * Public: List feedbacks and average rating for a specific station
     */
    public function stationFeedbacks(string $stationId): JsonResponse
    {
        // public endpoint: only Verified stations
        $station = Station::where('station_id', $stationId)->where('verification_status', 'Verified')->first();
        if (! $station) {
            return response()->json(['success' => false, 'message' => 'Station not found.'], 404);
        }

        $feedbacks = Feedback::where('station_id', $stationId)
            ->with([
                'user:user_id,full_name',
                'responses.operator:user_id,full_name',
            ])
            ->latest()
            ->get();

        $avgRating = Feedback::where('station_id', $stationId)
            ->whereNotNull('rating')
            ->avg('rating');

        return response()->json([
            'success' => true,
            'message' => 'Station feedbacks retrieved.',
            'average_rating' => $avgRating ? round((float) $avgRating, 2) : null,
            'total_reviews' => $feedbacks->count(),
            'data' => $feedbacks,
        ]);
    }

    /**
     * Driver: Submit a rating, complaint, or suggestion for a station
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'station_id' => ['required', 'uuid', 'exists:stations,station_id'],
            'category' => ['required', 'in:Rating,Complaint,Suggestion'],
            'rating' => ['nullable', 'integer', 'between:1,5', 'required_if:category,Rating'],
            'comment_text' => ['required', 'string', 'max:1000'],
        ]);

        $isVerified = Station::where('station_id', $validated['station_id'])
            ->where('verification_status', 'Verified')
            ->exists();

        if (! $isVerified) {
            return response()->json(['success' => false, 'message' => 'Feedback can only be submitted for verified stations.'], 422);
        }

        $feedback = Feedback::create([
            'user_id' => $request->user()->user_id,
            'station_id' => $validated['station_id'],
            'category' => $validated['category'],
            'rating' => $validated['rating'] ?? null,
            'comment_text' => $validated['comment_text'],
            'ticket_status' => 'Received',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Feedback submitted successfully.',
            'data' => $feedback->load('station:station_id,name'),
        ], 201);
    }

    /**
     * Driver: View own submitted feedbacks & operator responses
     */
    public function myFeedbacks(Request $request): JsonResponse
    {
        $feedbacks = Feedback::where('user_id', $request->user()->user_id)
            ->with([
                'station:station_id,name,address',
                'responses.operator:user_id,full_name',
            ])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Your feedbacks retrieved.',
            'data' => $feedbacks,
        ]);
    }

    /**
     * Operator / Admin: List feedbacks submitted on their stations
     */
    public function operatorFeedbacks(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Feedback::with([
            'user:user_id,full_name,phone',
            'station:station_id,name,operator_id',
            'responses.operator:user_id,full_name',
        ])->latest();

        if ($user->role !== 'System_Admin') {
            $query->whereHas('station', fn ($q) => $q->where('operator_id', $user->user_id));
        }

        return response()->json([
            'success' => true,
            'message' => 'Station tickets retrieved.',
            'data' => $query->get(),
        ]);
    }

    /**
     * Operator / Admin: Respond to a feedback ticket & update its status
     */
    public function respond(Request $request, string $feedbackId): JsonResponse
    {
        $feedback = Feedback::with('station')->where('feedback_id', $feedbackId)->first();
        if (! $feedback) {
            return response()->json(['success' => false, 'message' => 'Feedback ticket not found.'], 404);
        }

        $user = $request->user();
        if ($user->role !== 'System_Admin' && $feedback->station->operator_id !== $user->user_id) {
            return response()->json(['success' => false, 'message' => 'Forbidden: Not your station ticket.'], 403);
        }

        $validated = $request->validate([
            'response_text' => ['required', 'string', 'max:1000'],
            'ticket_status' => ['sometimes', 'in:Under_Review,Resolved,Closed'],
        ]);

        $response = FeedbackResponse::create([
            'feedback_id' => $feedback->feedback_id,
            'operator_id' => $user->user_id,
            'response_text' => $validated['response_text'],
            'responded_at' => now(),
        ]);

        $feedback->update([
            'ticket_status' => $validated['ticket_status'] ?? 'Resolved',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Response posted and ticket updated.',
            'data' => $feedback->fresh(['responses.operator:user_id,full_name']),
        ], 201);
    }
}
