/**
 * useWarehouseRealTime.js
 *
 * Listens on the public 'warehouse' channel for:
 *   - warehouse.task_created   → triggers a refresh of WarehouseTasksManager
 *   - warehouse.task_completed → fires when a warehouse task is completed
 *
 * Usage:
 *   const { newTasksCount, clearNewTasks } = useWarehouseRealTime({ onNewTask, onTaskCompleted });
 */
import { useState, useEffect, useRef, useCallback } from 'react';
import { getEcho } from '../config/echoClient';

export function useWarehouseRealTime({ onNewTask, onTaskCompleted } = {}) {
  const [newTasksCount, setNewTasksCount] = useState(0);
  const channelRef                         = useRef(null);

  const onNewTaskRef        = useRef(onNewTask);
  const onTaskCompletedRef  = useRef(onTaskCompleted);

  useEffect(() => { onNewTaskRef.current       = onNewTask; },       [onNewTask]);
  useEffect(() => { onTaskCompletedRef.current = onTaskCompleted; }, [onTaskCompleted]);

  const clearNewTasks = useCallback(() => setNewTasksCount(0), []);

  useEffect(() => {
    const echo = getEcho();
    if (!echo) return;

    channelRef.current = echo
      .channel('warehouse')
      .listen('.warehouse.task_created', (payload) => {
        setNewTasksCount(prev => prev + 1);
        onNewTaskRef.current?.(payload);
      })
      .listen('.warehouse.task_completed', (payload) => {
        onTaskCompletedRef.current?.(payload);
      });

    return () => {
      if (channelRef.current) {
        echo.leave('warehouse');
        channelRef.current = null;
      }
    };
  }, []);

  return { newTasksCount, clearNewTasks };
}
