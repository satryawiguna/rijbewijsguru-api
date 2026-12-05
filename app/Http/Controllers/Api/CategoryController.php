<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\CategoryStudentDashboardResource;
use App\Services\Contracts\ICategoryService;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    protected ICategoryService $categoryService;

    public function __construct(ICategoryService $categoryService)
    {
        $this->categoryService = $categoryService;
    }

    /**
     * List Categories
     *
     * @group Categories
     *
     * Get a list of categories with optional filtering, searching, sorting and pagination capabilities.
     * When page and limit parameters are not provided, returns all results without pagination.
     *
     * @queryParam page integer optional The page number for pagination. When omitted, pagination is disabled. Example: 1
     * @queryParam limit integer optional Number of items per page (max 100). When omitted, pagination is disabled. Example: 15
     * @queryParam type string optional Filter categories by type. Example: exam
     * @queryParam keyword string optional Search keyword to filter categories by name or description. Example: driving
     * @queryParam sortField string optional Field to sort by (e.g., name, created_at, type). Example: name
     * @queryParam sortOrder string optional Sort order: asc or desc. Example: asc
     *
     * @param Request $request
     */
    public function index(Request $request)
    {
        // Validate request parameters
        $request->validate([
            'page' => 'integer|min:1',
            'limit' => 'integer|min:1|max:100',
            'type' => 'string|in:EXAM,QUESTION',
            'keyword' => 'string|max:255',
            'sortField' => 'string|in:id,name,type,created_at,updated_at',
            'sortOrder' => 'string|in:asc,desc'
        ]);

        // Extract parameters
        $page = $request->input('page');
        $limit = $request->input('limit');
        $keyword = $request->input('keyword');
        $sortField = $request->input('sortField');
        $sortOrder = $request->input('sortOrder', 'asc');

        // Build filters array
        $filters = [];
        if ($request->has('type')) {
            $filters['type'] = $request->input('type');
        }

        // Determine if pagination is requested
        $isPaginated = $page !== null && $limit !== null;

        $categories = $this->categoryService->listCategories($filters, $limit, $page, $keyword, $sortField, $sortOrder);

        // Return different response format based on pagination mode
        if ($isPaginated) {
            return response()->json([
                'type'=>'SUCCESS',
                'code_status'=>200,
                'result' => CategoryResource::collection($categories->items()),
                'pagination'=>[
                    'page'=>$categories->currentPage(),
                    'limit'=>$categories->perPage(),
                    'total'=>$categories->total(),
                    'totalPages'=>$categories->lastPage(),
                    'hasMore'=>$categories->hasMorePages()
                ]
            ]);
        } else {
            return response()->json([
                'type'=>'SUCCESS',
                'code_status'=>200,
                'result' => CategoryResource::collection($categories)
            ]);
        }
    }

    /**
     * List Categories for Client.
     * @group Categories
     *
     * Get a list of categories with optional filtering, searching, sorting and pagination capabilities.
     * When page and limit parameters are not provided, returns all results without pagination.
     *
     * @queryParam page integer optional The page number for pagination. When omitted, pagination is disabled. Example: 1
     * @queryParam limit integer optional Number of items per page (max 100). When omitted, pagination is disabled. Example: 15
     * @queryParam type string optional Filter categories by type. Example: exam
     * @queryParam keyword string optional Search keyword to filter categories by name or description. Example: driving
     * @queryParam sortField string optional Field to sort by (e.g., name, created_at, type). Example: name
     * @queryParam sortOrder string optional Sort order: asc or desc. Example: asc
     *
     * @param Request $request
     */
    public function indexClient(Request $request)
    {
        // Validate request parameters
        $request->validate([
            'page' => 'integer|min:1',
            'limit' => 'integer|min:1|max:100',
            'type' => 'string|in:EXAM,QUESTION',
            'keyword' => 'string|max:255',
            'sortField' => 'string|in:id,name,type,created_at,updated_at',
            'sortOrder' => 'string|in:asc,desc'
        ]);

        // Extract parameters
        $page = $request->input('page');
        $limit = $request->input('limit');
        $keyword = $request->input('keyword');
        $sortField = $request->input('sortField');
        $sortOrder = $request->input('sortOrder', 'asc');

        // Build filters array
        $filters = [];
        if ($request->has('type')) {
            $filters['type'] = $request->input('type');
        }

        // Determine if pagination is requested
        $isPaginated = $page !== null && $limit !== null;

        $categories = $this->categoryService->listCategories($filters, $limit, $page, $keyword, $sortField, $sortOrder);

        // Return different response format based on pagination mode
        if ($isPaginated) {
            return response()->json([
                'type'=>'SUCCESS',
                'code_status'=>200,
                'result' => CategoryResource::collection($categories->items()),
                'pagination'=>[
                    'page'=>$categories->currentPage(),
                    'limit'=>$categories->perPage(),
                    'total'=>$categories->total(),
                    'totalPages'=>$categories->lastPage(),
                    'hasMore'=>$categories->hasMorePages()
                ]
            ]);
        } else {
            return response()->json([
                'type'=>'SUCCESS',
                'code_status'=>200,
                'result' => CategoryResource::collection($categories)
            ]);
        }
    }

    /**
     * Show Category.
     *
     * @group Categories
     *
     * Get details of a specific category by ID.
     *
     * @urlParam id int required The ID of the category. Example: 1
     *
     * @param int $id
     */
    public function show(int $id)
    {
        $category = $this->categoryService->findById($id);

        if (!$category) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 404,
                'message' => 'Category not found'
            ], 404);
        }

        return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 200,
            'result' => new CategoryResource($category)
        ]);
    }

    /**
     * Show Category for Client.
     * @group Categories
     *
     * Get details of a specific category by ID.
     *
     * @urlParam id int required The ID of the category. Example: 1
     *
     * @param int $id
     */
    public function showClient(int $id)
    {
        $category = $this->categoryService->findById($id);

        if (!$category) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 404,
                'message' => 'Category not found'
            ], 404);
        }

        return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 200,
            'result' => new CategoryResource($category)
        ]);
    }

    /**
     * Create Category.
     *
     * @group Categories
     *
     * Create a new category with the provided data.
     *
     * @bodyParam name string required The name of the category. Example: Driving Theory
     * @bodyParam description string optional The description of the category. Example: Category for driving theory questions
     * @bodyParam type string optional The type of the category. Example: exam
     * @bodyParam icon string optional The icon for the category (CSS class or SVG content). Example: fas fa-car
     * @bodyParam color string optional The color for the category (hex, rgb, or color name). Example: #FF5733
     *
     * @param Request $request
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
            'description' => 'nullable|string',
            'type' => 'nullable|string|in:EXAM,QUESTION',
            'icon' => 'nullable|string|max:1000',
            'color' => 'nullable|string|max:50',
        ]);

        $category = $this->categoryService->create($request->only(['name', 'description', 'type', 'icon', 'color']));

        return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 201,
            'message' => __('messages.category.created'),
            'result' => new CategoryResource($category)
        ], 201);
    }

    /**
     * Update Category.
     *
     * @group Categories
     *
     * Update an existing category with the provided data.
     *
     * @urlParam id int required The ID of the category to update. Example: 1
     * @bodyParam name string optional The name of the category. Example: Updated Driving Theory
     * @bodyParam description string optional The description of the category. Example: Updated category description
     * @bodyParam type string optional The type of the category. Example: updated_exam
     * @bodyParam icon string optional The icon for the category (CSS class or SVG content). Example: fas fa-car
     * @bodyParam color string optional The color for the category (hex, rgb, or color name). Example: #FF5733
     *
     * @param Request $request
     * @param int $id
     */
    public function update(Request $request, int $id)
    {
        $request->validate([
            'name' => 'sometimes|required|string|max:255|unique:categories,name,' . $id,
            'description' => 'nullable|string',
            'type' => 'nullable|string|in:EXAM,QUESTION',
            'icon' => 'nullable|string|max:1000',
            'color' => 'nullable|string|max:50',
        ]);

        $category = $this->categoryService->update($id, $request->only(['name', 'description', 'type', 'icon', 'color']));

        if (!$category) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 404,
                'message' => 'Category not found'
            ], 404);
        }

        return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 200,
            'message' => __('messages.category.updated'),
            'result' => new CategoryResource($category)
        ]);
    }

    /**
     * Delete Category.
     *
     * @group Categories
     *
     * Delete a category by ID.
     *
     * @urlParam id int required The ID of the category to delete. Example: 1
     *
     * @param int $id
     */
    public function destroy(int $id)
    {
        $deleted = $this->categoryService->delete($id);

        if (!$deleted) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 404,
                'message' => 'Category not found'
            ], 404);
        }

        return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 200,
            'message' => __('messages.category.deleted')
        ]);
    }

    /**
     * List Categories at Student.
     *
     * @group Categories
     *
     * Get a list of categories for student dashboard with question counts and correct answer counts.
     * This endpoint shows only the questions from exams that the student has taken (not all questions in the category).
     * It displays how many questions the student encountered in their taken exams and how many they answered correctly.
     * Correct answers are counted uniquely per question (no duplicates even if exam is taken multiple times).
     * When page and limit parameters are not provided, returns all results without pagination.
     *
     * @queryParam page integer optional The page number for pagination. When omitted, pagination is disabled. Example: 1
     * @queryParam limit integer optional Number of items per page (max 100). When omitted, pagination is disabled. Example: 15
     * @queryParam type string optional Filter categories by type. Example: EXAM
     * @queryParam keyword string optional Search keyword to filter categories by name or description. Example: driving
     * @queryParam sortField string optional Field to sort by (e.g., name, created_at, type). Example: name
     * @queryParam sortOrder string optional Sort order: asc or desc. Example: asc
     *
     * @param Request $request
     */
    public function studentDashboard(Request $request)
    {
        // Validate request parameters
        $request->validate([
            'page' => 'integer|min:1',
            'limit' => 'integer|min:1|max:100',
            'type' => 'string|in:EXAM,QUESTION',
            'keyword' => 'string|max:255',
            'sortField' => 'string|in:id,name,type,created_at,updated_at',
            'sortOrder' => 'string|in:asc,desc'
        ]);

        // Get authenticated student ID
        $studentId = $request->user()->id;

        // Extract parameters
        $page = $request->input('page');
        $limit = $request->input('limit');
        $keyword = $request->input('keyword');
        $sortField = $request->input('sortField');
        $sortOrder = $request->input('sortOrder', 'asc');

        // Build filters array
        $filters = [];
        if ($request->has('type')) {
            $filters['type'] = $request->input('type');
        }

        // Determine if pagination is requested
        $isPaginated = $page !== null && $limit !== null;

        $categories = $this->categoryService->listCategoriesForStudent(
            $studentId,
            $filters,
            $limit,
            $page,
            $keyword,
            $sortField,
            $sortOrder
        );

        // Return different response format based on pagination mode
        if ($isPaginated) {
            return response()->json([
                'type'=>'SUCCESS',
                'code_status'=>200,
                'result' => CategoryStudentDashboardResource::collection($categories->items()),
                'pagination'=>[
                    'page'=>$categories->currentPage(),
                    'limit'=>$categories->perPage(),
                    'total'=>$categories->total(),
                    'totalPages'=>$categories->lastPage(),
                    'hasMore'=>$categories->hasMorePages()
                ]
            ]);
        } else {
            return response()->json([
                'type'=>'SUCCESS',
                'code_status'=>200,
                'result' => CategoryStudentDashboardResource::collection($categories)
            ]);
        }
    }
}
