<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PrintJobStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexPrintJobRequest;
use App\Http\Requests\StorePrintJobRequest;
use App\Http\Requests\UpdatePrintJobRequest;
use App\Http\Resources\PrintJobResource;
use App\Models\PrintJob;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class PrintJobController extends Controller
{
    public function index(IndexPrintJobRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $query = PrintJob::query();

        foreach (['status', 'material', 'priority'] as $filter) {
            if (isset($filters[$filter])) {
                $query->where($filter, $filters[$filter]);
            }
        }

        if (isset($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $query->orderBy(
            $filters['sort'] ?? 'created_at',
            $filters['direction'] ?? 'desc',
        );

        return PrintJobResource::collection(
            $query->paginate($filters['per_page'] ?? 15)->withQueryString(),
        );
    }

    public function store(StorePrintJobRequest $request): PrintJobResource
    {
        $data = $this->applyLifecycleDates($request->validated());
        $data['created_by'] = $request->user()?->getAuthIdentifier();
        $data['updated_by'] = $data['created_by'];
        $printJob = PrintJob::create($data);

        return new PrintJobResource($printJob);
    }

    public function show(PrintJob $printJob): PrintJobResource
    {
        return new PrintJobResource($printJob);
    }

    public function update(UpdatePrintJobRequest $request, PrintJob $printJob): PrintJobResource
    {
        $data = $this->applyLifecycleDates($request->validated(), $printJob);
        $data['updated_by'] = $request->user()?->getAuthIdentifier();
        $printJob->update($data);

        return new PrintJobResource($printJob->refresh());
    }

    public function destroy(PrintJob $printJob): Response
    {
        $printJob->delete();

        return response()->noContent();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function applyLifecycleDates(array $data, ?PrintJob $printJob = null): array
    {
        $status = $data['status'] ?? $printJob?->status ?? PrintJobStatus::Pending->value;

        if ($status === PrintJobStatus::Printing->value && ! array_key_exists('started_at', $data) && ! $printJob?->started_at) {
            $data['started_at'] = now();
        }

        if ($status === PrintJobStatus::Completed->value && ! array_key_exists('completed_at', $data) && ! $printJob?->completed_at) {
            $data['completed_at'] = now();
        }

        if (isset($data['status']) && $status !== PrintJobStatus::Completed->value && ! array_key_exists('completed_at', $data)) {
            $data['completed_at'] = null;
        }

        return $data;
    }
}
