<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\BrandAsset;
use App\Models\BrandAssetExtraction;
use App\Models\Workspace;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class BrandAssetController extends Controller
{
    private const SECTIONS = [
        'basic_info',
        'vision_mission_values',
        'visual_identity',
        'personality',
        'communication',
        'positioning',
        'goals',
    ];

    private const SECTION_FIELDS = [
        'basic_info' => [
            'name',
            'international_name',
            'industry',
            'geo_scope',
            'business_description',
            'products',
            'services',
            'additional_information',
        ],
        'vision_mission_values' => [
            'vision',
            'mission',
            'values',
        ],
        'visual_identity' => [
            'tagline',
            'fonts',
            'primary_color',
            'secondary_color',
            'accent_color',
            'visual_description',
        ],
        'personality' => [
            'personality_description',
            'personality_traits',
            'desired_perception',
        ],
        'communication' => [
            'tone_description',
            'language',
            'dialect',
            'writing_style',
            'preferred_expressions',
            'avoided_expressions',
        ],
        'positioning' => [
            'competitive_advantage',
            'value_proposition',
            'reasons_to_choose',
            'competitor_context',
        ],
        'goals' => [
            'business_goals',
            'marketing_goals',
            'current_priorities',
            'goals_timeframe',
        ],
    ];

    private function getBrand(): Brand
    {
        $workspace = Workspace::query()->firstOrFail();

        return Brand::query()->firstOrCreate([
            'workspace_id' => $workspace->id,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:20'],
            'files.*' => [
                'required',
                'file',
                'max:20480',
                'mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv',
            ],
            'file_sections' => [
                'required',
                'array',
                'size:' . count($request->file('files', [])),
            ],
            'file_sections.*' => [
                'required',
                'string',
                Rule::in(self::SECTIONS),
            ],
        ], [
            'files.required' => 'يرجى اختيار ملف واحد على الأقل.',
            'files.max' => 'الحد الأقصى هو 20 ملفًا في الطلب الواحد.',
            'files.*.max' => 'يجب ألا يتجاوز حجم الملف الواحد 20 ميجابايت.',
            'files.*.mimes' => 'نوع أحد الملفات غير مدعوم.',
            'file_sections.size' => 'عدد الأقسام المحددة لا يطابق عدد الملفات.',
            'file_sections.*.in' => 'القسم المرتبط بأحد الملفات غير صالح.',
        ]);

        $brand = $this->getBrand();
        $uploadedPaths = [];

        try {
            $assets = DB::transaction(function () use (
                $request,
                $validated,
                $brand,
                &$uploadedPaths
            ) {
                $createdAssets = [];

                foreach ($request->file('files') as $index => $file) {
                    $sectionKey = $validated['file_sections'][$index];

                    $path = $file->store(
                        "brands/{$brand->id}/{$sectionKey}",
                        'public'
                    );

                    if (!$path) {
                        throw new RuntimeException('تعذر حفظ أحد الملفات.');
                    }

                    $uploadedPaths[] = $path;

                    $createdAssets[] = BrandAsset::create([
                        'brand_id' => $brand->id,
                        'section_key' => $sectionKey,
                        'original_name' => $file->getClientOriginalName(),
                        'file_path' => $path,
                        'disk' => 'public',
                        'mime_type' => $file->getMimeType(),
                        'file_size' => $file->getSize(),
                        'source' => 'user',
                        'asset_approval_status' => 'pending',
                        'processing_status' => 'uploaded',
                        'review_status' => 'not_reviewed',
                        'analysis_data' => null,
                        'metadata' => [
                            'uploaded_by' => $request->user()?->id,
                        ],
                    ]);
                }

                return $createdAssets;
            });

            return response()->json([
                'success' => true,
                'message' => 'تم رفع الملفات بنجاح، وهي الآن بانتظار المراجعة.',
                'data' => [
                    'assets' => array_map(
                        fn (BrandAsset $asset) => $this->assetResponse($asset),
                        $assets
                    ),
                ],
            ]);
        } catch (Throwable $exception) {
            foreach ($uploadedPaths as $path) {
                Storage::disk('public')->delete($path);
            }

            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء رفع الملفات وحفظ بياناتها.',
            ], 500);
        }
    }

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'section' => ['required', 'string', Rule::in(self::SECTIONS)],
        ]);

        $brand = $this->getBrand();

        $assets = BrandAsset::query()
            ->where('brand_id', $brand->id)
            ->where('section_key', $validated['section'])
            ->latest()
            ->get()
            ->map(fn (BrandAsset $asset) => $this->assetResponse($asset))
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'assets' => $assets,
            ],
        ]);
    }
/**
 * حذف المرفق وبيانات المعلومات المستخرجة المرتبطة به.
 */
public function destroy(string $asset): JsonResponse
{
    $brand = $this->getBrand();

    $record = BrandAsset::query()
        ->where('brand_id', $brand->id)
        ->whereKey($asset)
        ->firstOrFail();

    $disk = $record->disk;
    $filePath = $record->file_path;

    DB::transaction(function () use ($record) {
        $record->delete();
    });

    try {
        $deleted = Storage::disk($disk)->delete($filePath);

        if (!$deleted) {
            Log::warning('Brand asset file could not be deleted from storage.', [
                'asset_id' => $asset,
                'file_path' => $filePath,
            ]);
        }
    } catch (Throwable $exception) {
        Log::error('Brand asset storage deletion failed.', [
            'asset_id' => $asset,
            'exception' => $exception->getMessage(),
        ]);
    }

    return response()->json([
        'success' => true,
        'message' => 'تم حذف المرفق بنجاح.',
        'data' => [
            'asset_id' => $asset,
        ],
    ]);
}
    public function updateApproval(
        Request $request,
        string $asset
    ): JsonResponse {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
        ]);

        $brand = $this->getBrand();

        $updatedAsset = DB::transaction(function () use (
            $brand,
            $asset,
            $validated
        ) {
            $record = BrandAsset::query()
                ->where('brand_id', $brand->id)
                ->whereKey($asset)
                ->lockForUpdate()
                ->firstOrFail();

            $record->asset_approval_status = $validated['status'];
            $record->save();

            return $record->fresh();
        });

        return response()->json([
            'success' => true,
            'message' => $validated['status'] === 'approved'
                ? 'تم اعتماد المرفق بنجاح.'
                : 'تم رفض المرفق.',
            'data' => [
                'asset' => $this->assetResponse($updatedAsset),
            ],
        ]);
    }

    /**
     * استخراج المعلومات من مرفق معتمد فقط.
     * المقترحات مؤقتة ولا تحفظ في قاعدة البيانات.
     * يصدر الخادم رمزًا مشفرًا لكل مقترح للتحقق منه عند الاعتماد.
     */
    public function extract(string $asset): JsonResponse
    {
        $brand = $this->getBrand();

        $record = BrandAsset::query()
            ->where('brand_id', $brand->id)
            ->whereKey($asset)
            ->firstOrFail();

        if ($record->asset_approval_status !== 'approved') {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن تحليل المرفق قبل اعتماده.',
            ], 422);
        }

        $disk = Storage::disk($record->disk);

        if (!$disk->exists($record->file_path)) {
            return response()->json([
                'success' => false,
                'message' => 'الملف الأصلي غير موجود في مساحة التخزين.',
            ], 404);
        }

        $extension = strtolower(
            pathinfo($record->original_name, PATHINFO_EXTENSION)
        );

        $supportedTypes = [
            'jpg',
            'jpeg',
            'png',
            'webp',
            'gif',
            'pdf',
            'txt',
            'csv',
        ];

        if (!in_array($extension, $supportedTypes, true)) {
            return response()->json([
                'success' => false,
                'message' => 'استخراج المعلومات من هذا النوع من الملفات غير مدعوم حاليًا.',
            ], 422);
        }

        $groqKey = config('services.groq.api_key');
        $groqModel = config('services.groq.model');

        if (!$groqKey || !$groqModel) {
            return response()->json([
                'success' => false,
                'message' => 'إعدادات خدمة تحليل النصوص غير مكتملة.',
            ], 500);
        }

        try {
            $fileContent = $disk->get($record->file_path);
            $sourceContent = '';

            if (in_array($extension, ['txt', 'csv'], true)) {
                $sourceContent = mb_convert_encoding(
                    $fileContent,
                    'UTF-8',
                    'UTF-8'
                );

                $sourceContent = mb_substr($sourceContent, 0, 40000);
            } else {
                $geminiKey = config('services.gemini.api_key');
                $geminiModel = config('services.gemini.model');

                if (!$geminiKey || !$geminiModel) {
                    return response()->json([
                        'success' => false,
                        'message' => 'إعدادات خدمة تحليل الصور والمستندات غير مكتملة.',
                    ], 500);
                }

                $geminiResponse = Http::timeout(120)->post(
                    'https://generativelanguage.googleapis.com/v1beta/models/'
                    . $geminiModel
                    . ':generateContent?key='
                    . $geminiKey,
                    [
                        'contents' => [
                            [
                                'parts' => [
                                    [
                                        'text' =>
                                            'استخرج المعلومات والحقائق الموجودة فعليًا في هذا الملف. '
                                            . 'لا تضف معلومات غير موجودة. '
                                            . 'احتفظ بالنصوص الأصلية المهمة كما وردت. '
                                            . 'اذكر رقم الصفحة عند توفره. '
                                            . 'أعد النص المستخرج باللغة الأصلية للمستند.',
                                    ],
                                    [
                                        'inline_data' => [
                                            'mime_type' => $record->mime_type,
                                            'data' => base64_encode($fileContent),
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        'generationConfig' => [
                            'temperature' => 0.1,
                            'maxOutputTokens' => 8192,
                        ],
                    ]
                );

                if (!$geminiResponse->successful()) {
                    throw new RuntimeException(
                        'Gemini extraction failed: '
                        . $geminiResponse->status()
                    );
                }

                $sourceContent = collect(
                    $geminiResponse->json(
                        'candidates.0.content.parts',
                        []
                    )
                )
                    ->pluck('text')
                    ->filter()
                    ->implode("\n");

                if ($sourceContent === '') {
                    throw new RuntimeException(
                        'Gemini returned empty extraction.'
                    );
                }
            }

            $sectionKey = $record->section_key;
            $allowedFields = self::SECTION_FIELDS[$sectionKey] ?? [];

            $prompt = [
                'instructions' => [
                    'أنت متخصص في استخراج بيانات العلامات التجارية من المصادر.',
                    'استخرج فقط المعلومات التي يدعمها محتوى المصدر بوضوح.',
                    'لا تخترع حقائق أو أسماء أو أرقامًا أو أهدافًا.',
                    'لا تستنتج معلومات غير موجودة في المصدر.',
                    'كل اقتراح يجب أن يرتبط بحقل من الحقول المسموح بها.',
                    'أرفق مقتطفًا حرفيًا من المصدر يدعم كل اقتراح.',
                    'أعد JSON صالحًا فقط دون Markdown أو نص إضافي.',
                    'استخدم اللغة العربية في القيمة والسبب، مع إبقاء المقتطف بلغته الأصلية.',
                ],
                'section_key' => $sectionKey,
                'allowed_fields' => $allowedFields,
                'source_file' => $record->original_name,
                'source_content' => mb_substr($sourceContent, 0, 40000),
                'required_output' => [
                    'suggestions' => [
                        [
                            'field_key' => 'اسم الحقل',
                            'suggested_value' => 'المعلومة المستخرجة',
                            'reason' => 'سبب استخراج المعلومة',
                            'source_excerpt' => 'مقتطف حرفي من المصدر',
                            'source_reference' => [
                                'page' => 'رقم الصفحة إن توفر',
                                'location' => 'موضع المعلومة إن توفر',
                            ],
                        ],
                    ],
                ],
            ];

            $groqResponse = Http::withToken($groqKey)
                ->acceptJson()
                ->timeout(120)
                ->post(
                    'https://api.groq.com/openai/v1/chat/completions',
                    [
                        'model' => $groqModel,
                        'messages' => [
                            [
                                'role' => 'system',
                                'content' =>
                                    'أعد JSON صالحًا فقط وفق البنية المطلوبة. '
                                    . 'لا تضف أي نص خارج JSON.',
                            ],
                            [
                                'role' => 'user',
                                'content' => json_encode(
                                    $prompt,
                                    JSON_UNESCAPED_UNICODE
                                    | JSON_UNESCAPED_SLASHES
                                ),
                            ],
                        ],
                        'temperature' => 0.1,
                        'max_completion_tokens' => 8000,
                    ]
                );

            if (!$groqResponse->successful()) {
                throw new RuntimeException(
                    'Groq extraction failed: '
                    . $groqResponse->status()
                );
            }

            if (
                $groqResponse->json('choices.0.finish_reason') === 'length'
            ) {
                throw new RuntimeException(
                    'Groq extraction response was truncated.'
                );
            }

            $content = $groqResponse->json(
                'choices.0.message.content'
            );

            if (!is_string($content) || trim($content) === '') {
                throw new RuntimeException('Empty Groq response.');
            }

            $content = trim($content);
            $content = preg_replace('/^```(?:json)?\s*/i', '', $content);
            $content = preg_replace('/\s*```$/', '', $content);

            $result = json_decode($content, true);

            if (
                !is_array($result)
                || !isset($result['suggestions'])
                || !is_array($result['suggestions'])
            ) {
                throw new RuntimeException('Invalid extraction JSON.');
            }

            $suggestions = [];

            foreach ($result['suggestions'] as $suggestion) {
                if (!is_array($suggestion)) {
                    continue;
                }

                $fieldKey = $suggestion['field_key'] ?? null;
                $value = $suggestion['suggested_value'] ?? null;
                $excerpt = $suggestion['source_excerpt'] ?? null;

                if (
                    !is_string($fieldKey)
                    || !in_array($fieldKey, $allowedFields, true)
                    || !is_string($value)
                    || trim($value) === ''
                    || !is_string($excerpt)
                    || trim($excerpt) === ''
                ) {
                    continue;
                }

                $reference = $suggestion['source_reference'] ?? [];

                if (!is_array($reference)) {
                    $reference = [];
                }

                $proposalPayload = [
                    'asset_id' => (string) $record->id,
                    'section_key' => $sectionKey,
                    'field_key' => $fieldKey,
                    'proposed_value' => trim($value),
                    'source_excerpt' => trim($excerpt),
                    'source_reference' => $reference,
                    'issued_at' => now()->timestamp,
                ];

                $approvalToken = Crypt::encryptString(
                    json_encode(
                        $proposalPayload,
                        JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                    )
                );

                $suggestions[] = [
                    'asset_id' => $record->id,
                    'section_key' => $sectionKey,
                    'field_key' => $fieldKey,
                    'suggested_value' => trim($value),
                    'reason' => is_string($suggestion['reason'] ?? null)
                        ? trim($suggestion['reason'])
                        : '',
                    'source_excerpt' => trim($excerpt),
                    'source_reference' => $reference,
                    'approval_token' => $approvalToken,
                ];
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'asset_id' => $record->id,
                    'suggestions' => $suggestions,
                ],
                'message' => count($suggestions)
                    ? 'اكتمل استخراج المعلومات. راجع المقترحات قبل اعتمادها.'
                    : 'اكتمل التحليل، ولم يتم العثور على معلومات مناسبة للاستخراج.',
            ]);
        } catch (Throwable $exception) {
            Log::error('Brand asset extraction failed.', [
                'asset_id' => $record->id,
                'exception' => $exception->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'تعذر استخراج المعلومات من المرفق. حاول مرة أخرى.',
            ], 502);
        }
    }

    /**
     * حفظ المعلومة بعد موافقة المستخدم فقط.
     * بيانات المصدر والقيمة المقترحة تستعاد من الرمز المشفر.
     */
    public function approveExtraction(
        Request $request,
        string $asset
    ): JsonResponse {
        $validated = $request->validate([
            'approval_token' => ['required', 'string', 'max:30000'],
            'approved_value' => ['required', 'string', 'max:12000'],
        ]);

        try {
            $decrypted = Crypt::decryptString(
                $validated['approval_token']
            );

            $payload = json_decode($decrypted, true);

            if (!is_array($payload)) {
                throw new RuntimeException('Invalid approval payload.');
            }
        } catch (DecryptException | RuntimeException $exception) {
            return response()->json([
                'success' => false,
                'message' => 'رمز المقترح غير صالح أو تم تغييره. أعد تحليل المرفق.',
            ], 422);
        }

        $issuedAt = $payload['issued_at'] ?? null;

        if (
            !is_numeric($issuedAt)
            || (int) $issuedAt > now()->timestamp
            || now()->timestamp - (int) $issuedAt > 1800
        ) {
            return response()->json([
                'success' => false,
                'message' => 'انتهت صلاحية المقترح. أعد تحليل المرفق.',
            ], 422);
        }

        $brand = $this->getBrand();

        $assetRecord = BrandAsset::query()
            ->where('brand_id', $brand->id)
            ->whereKey($asset)
            ->firstOrFail();

        if (
            (string) ($payload['asset_id'] ?? '') !== (string) $assetRecord->id
            || ($payload['section_key'] ?? null) !== $assetRecord->section_key
        ) {
            return response()->json([
                'success' => false,
                'message' => 'المقترح لا يتطابق مع المرفق المحدد.',
            ], 422);
        }

        if ($assetRecord->asset_approval_status !== 'approved') {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن اعتماد معلومات مستخرجة من مرفق غير معتمد.',
            ], 422);
        }

        $fieldKey = $payload['field_key'] ?? null;
        $proposedValue = $payload['proposed_value'] ?? null;
        $sourceExcerpt = $payload['source_excerpt'] ?? null;
        $sourceReference = $payload['source_reference'] ?? [];

        $allowedFields = self::SECTION_FIELDS[$assetRecord->section_key] ?? [];

        if (
            !is_string($fieldKey)
            || !in_array($fieldKey, $allowedFields, true)
            || !is_string($proposedValue)
            || trim($proposedValue) === ''
            || !is_string($sourceExcerpt)
            || trim($sourceExcerpt) === ''
            || !is_array($sourceReference)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات المقترح غير مكتملة أو غير صالحة.',
            ], 422);
        }

        $approvedValue = trim($validated['approved_value']);

        if ($approvedValue === '') {
            return response()->json([
                'success' => false,
                'message' => 'القيمة المعتمدة لا يمكن أن تكون فارغة.',
            ], 422);
        }

        $extraction = DB::transaction(function () use (
            $assetRecord,
            $fieldKey,
            $proposedValue,
            $approvedValue,
            $sourceExcerpt,
            $sourceReference
        ) {
            return BrandAssetExtraction::create([
                'brand_asset_id' => $assetRecord->id,
                'field_key' => $fieldKey,
                'proposed_value' => [
                    'value' => trim($proposedValue),
                ],
                'approved_value' => [
                    'value' => $approvedValue,
                ],
                'decision_status' => 'approved',
                'source_excerpt' => trim($sourceExcerpt),
                'source_reference' => $sourceReference,
                'reviewed_at' => now(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'تم اعتماد المعلومة وحفظ مصدرها بنجاح.',
            'data' => [
                'extraction' => [
                    'id' => $extraction->id,
                    'brand_asset_id' => $extraction->brand_asset_id,
                    'field_key' => $extraction->field_key,
                    'proposed_value' => $extraction->proposed_value,
                    'approved_value' => $extraction->approved_value,
                    'decision_status' => $extraction->decision_status,
                    'source_excerpt' => $extraction->source_excerpt,
                    'source_reference' => $extraction->source_reference,
                    'reviewed_at' => $extraction->reviewed_at,
                ],
            ],
        ]);
    }

    private function assetResponse(BrandAsset $asset): array
    {
        return [
            'id' => $asset->id,
            'section_key' => $asset->section_key,
            'original_name' => $asset->original_name,
            'mime_type' => $asset->mime_type,
            'file_size' => $asset->file_size,
            'asset_approval_status' => $asset->asset_approval_status,
            'processing_status' => $asset->processing_status,
            'review_status' => $asset->review_status,
            'created_at' => $asset->created_at,
        ];
    }
}
