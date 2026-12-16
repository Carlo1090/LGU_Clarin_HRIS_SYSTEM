<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class AssistantController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $message = $request->validate(['message' => ['required', 'string', 'max:500']])['message'];
        $question = Str::lower($message);
        $reply = match (true) {
            Str::contains($question, ['sign in', 'log in', 'login', 'sign-in']) => 'Use the sign-in option on the welcome page. If you cannot access your account, contact your HR office.',
            Str::contains($question, ['leave', 'vacation']) => 'After signing in, open My Leave Requests in the portal to submit a request. Contact your HR office for policy or balance questions.',
            Str::contains($question, ['attendance', 'time record', 'dtr']) => 'After signing in, open My Attendance in the portal to review your attendance. Contact your HR office if a record needs correction.',
            Str::contains($question, ['payslip', 'pay slip']) => 'After signing in, open My Payslips in the portal. Contact your HR office if you need help with your pay details.',
            Str::contains($question, ['profile', 'personal information']) => 'After signing in, open My Profile in the portal. Contact your HR office if information needs to be corrected.',
            default => null,
        };

        if ($reply !== null) {
            return response()->json(['reply' => $reply]);
        }

        $key = config('services.hris_assistant.key');
        if (! $key) {
            return response()->json(['reply' => 'I can help with signing in, leave requests, attendance, payslips, and your profile. For other questions, please contact your HR office.']);
        }

        try {
            $response = Http::withToken($key)->timeout(15)->post('https://api.openai.com/v1/chat/completions', [
                'model' => config('services.hris_assistant.model', 'gpt-4o-mini'),
                'messages' => [
                    ['role' => 'system', 'content' => 'You are the LGU Clarin HRIS navigation assistant. Give concise, general guidance. Do not invent policies, balances, personal records, or system capabilities. You cannot access employee data. Refer uncertain questions to the HR office.'],
                    ['role' => 'user', 'content' => $message],
                ],
                'max_tokens' => 200,
            ]);
            $answer = $response->successful() ? $response->json('choices.0.message.content') : null;
        } catch (\Throwable $exception) {
            $answer = null;
        }

        return response()->json(['reply' => is_string($answer) && trim($answer) !== '' ? trim($answer) : 'The assistant is unavailable right now. Please try again later or contact your HR office.']);
    }
}
