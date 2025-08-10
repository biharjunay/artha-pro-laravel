<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Validator;

abstract class Controller
{
    protected array $data = [];
    protected int $pagination_rows = 10;
    protected string $model;
    protected array $relation_rule = [];
    protected array $create_rules = [];
    protected array $update_rules = [];

    public function index(Request $request): JsonResponse
    {
        $model = new $this->model;
        $query = $model->query();

        $inputs = $request->all();

        $query = $this->customSearch($request, $query);

        if (count($this->relation_rule) > 0) {
            foreach ($this->relation_rule as $rv) {
                $query->with($rv);
            }
        }

        $page = $inputs['page'] ?? null;

        if ($page) {
            $list = $query->paginate($this->pagination_rows);
            return $this->sendResponsePagination($list);
        }

        $list = $query->get();
        return $this->sendResponse($list);
    }


    public function show(Request $request, $id): JsonResponse
    {
        $model = new $this->model;
        $query = $model->newQuery();

        $query = $this->customDetail($request, $id, $query);
        if (count($this->relation_rule) > 0) {
            foreach ($this->relation_rule as $rv) {
                $query->with($rv);
            }
        }
        $product = $query->findOrFail($id);
        return $this->sendResponse($product);
    }

    public function store(Request $request): JsonResponse|Validator
    {
        $firstRequest = $request;
        $invalid = $this->beforeCreateValidation($request);
        if (!empty($invalid))
            return $invalid;

        $input = $request->validate($this->create_rules);

        try {
            $input = $this->beforeCreate($input);
            $model = new $this->model;
            $result = $model::create($input);
            $this->afterCreate($input, $result, $firstRequest);

            return $this->sendResponse($result);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 422);
        }
    }

    public function update(Request $request, $id): JsonResponse|Validator
    {
        $firstRequest = $request;

        $invalid = $this->beforeUpdateValidation($request);
        if (!empty($invalid)) {
            return $invalid;
        }

        try {
            $input = $this->update_rules ? $request->validate($this->update_rules) : $request->all();

            $input = $this->beforeUpdate($input, $id);

            $model = new $this->model;
            $data = $model->findOrFail($id);
            $data->fill($input);
            $data->save();

            $this->afterUpdate($input, $data, $firstRequest);

            return $this->sendResponse($data);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 422);
        }
    }


    public function destroy($id): JsonResponse
    {
        $model = new $this->model;
        $query = $model->query();
        $this->beforeDelete($id);
        $obj = $query->findOrFail($id);
        $obj->delete();
        return $this->sendResponse('');
    }

    protected function beforeCreateValidation(Request $request): JsonResponse|null
    {
        return null;
    }

    protected function beforeCreate(array $request)
    {
        return $request;
    }

    protected function afterCreate(array $request, $result, Request $firstRequest)
    {
    }

    protected function beforeUpdateValidation(Request $request): JsonResponse|null
    {
        return null;
    }

    protected function beforeUpdate($input, $id)
    {
        return $input;
    }

    protected function beforeDelete($id)
    {
    }

    protected function afterUpdate(array $request, $result, Request $firstRequest)
    {
    }

    protected function beforeSearch()
    {
    }

    protected function customSearch(Request $request, $query)
    {
        return $query;
    }

    protected function customDetail($request, $id, $query)
    {
        return $query;
    }

    protected function sendResponse($result, $status = 200, $message = 'Success'): JsonResponse
    {
        return response()->json([
            'data' => $result,
            'message' => $message
        ], $status);
    }

    protected function sendResponsePagination($result, $status = 200, $message = 'Success'): JsonResponse
    {
        return response()->json(array_merge(
            [
                'message' => $message,
            ],
            $result->toArray()
        ), $status);
    }

    protected function sendError($error, $status): JsonResponse
    {
        return response()->json([
            'status' => $status,
            'error' => $error
        ], $status);
    }
}
